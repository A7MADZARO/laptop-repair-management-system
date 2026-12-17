<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class InvoiceIssueDateTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function login(string $role): User
    {
        $user = User::create(['name' => ucfirst($role), 'email' => $role.'@example.test',
            'role' => $role, 'is_active' => true, 'email_verified_at' => now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
        return $user;
    }

    private function assertPdfText(string $pdf, string $expected): void
    {
        $this->assertStringStartsWith('%PDF-', $pdf);
        // mPDF stores the visible page text in deflated PDF streams.
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);
        foreach ($matches[1] as $stream) {
            $content = @gzuncompress($stream) ?: $stream;
            if (str_contains($content, 'BT') &&
                str_contains(str_replace("\0", '', $content), $expected)) {
                $this->addToAssertionCount(1);
                return;
            }
        }
        $this->fail("Missing text in PDF page: ".$expected);
    }

    public function test_owner_downloads_original_issue_date_in_both_languages(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $staff = User::where('role','staff')->firstOrFail();
        $invoice = DB::table('invoices')->insertGetId([
            'invoice_number'=>'INV-101','order_id'=>$id,'type'=>'inspection','total_amount'=>'15.00',
            'issued_by'=>$staff->id,'issued_at'=>'2025-03-17 23:42:00','status'=>'paid',
            'paid_by'=>$staff->id,'paid_at'=>'2025-04-01 09:00:00',
        ]);
        $this->app['auth']->forgetGuards();
        $this->withToken($customer->createToken('test')->plainTextToken);
        $path = '/api/v1/invoices/'.$invoice.'/pdf';
        foreach (['en'=>'Issue date','ar'=>'تاريخ الإصدار'] as $language=>$label) {
            $response = $this->withHeader('Accept-Language',$language)->get($path);
            $response->assertOk()->assertHeader('Content-Type','application/pdf');
            $pdf = $response->getContent();
            $this->assertPdfText($pdf, '2025-03-17');
            $this->assertStringContainsString(mb_convert_encoding($label,'UTF-16BE','UTF-8'), $pdf);
        }
        $other = User::create(['name'=>'Other','role'=>'customer','is_active'=>true,'email_verified_at'=>now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken);
        $this->getJson($path)->assertForbidden();
    }
}
