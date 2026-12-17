<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class ManagerReportsTest extends TestCase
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
        $document = (new \Smalot\PdfParser\Parser())->parseContent($pdf);
        $this->assertStringContainsString($expected, $document->getText());
    }

    public function test_date_boundaries_durations_and_paid_revenue(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $this->getJson('/api/v1/reports/orders')->assertForbidden();
        $this->getJson('/api/v1/reports/revenue?format=pdf')->assertForbidden();
        $manager = $this->login('manager');
        $orders = DB::table('repair_orders');
        $device = $orders->value('device_id');
        $day = '2026-01-31';
        $orders->where('id',$id)->update(['created_at'=>$day.' 00:00:00','received_at'=>$day.' 08:00:00','status'=>'Delivered']);
        foreach (['10:00:00','11:00:00'] as $time) {
            DB::table('order_status_history')->insert(['order_id'=>$id,'to_status'=>'Ready','changed_at'=>$day.' '.$time]);
        }
        $ids = [$id];
        foreach (['Ready','Received','Cancelled'] as $i=>$status) {
            $ids[] = DB::table('repair_orders')->insertGetId([
                'order_number'=>'RO-'.$i,'device_id'=>$device,'created_by'=>$manager->id,
                'source'=>'walk_in','fault_description'=>'Test','status'=>$status,
                'created_at'=>$i === 2 ? '2026-02-01 00:00:00' : $day.' 23:59:59',
                'received_at'=>'2026-02-01 00:00:00',
            ]);
        }
        DB::table('order_status_history')->insert(['order_id'=>$ids[1],'to_status'=>'Ready','changed_at'=>'2026-02-01 05:30:00']);
        foreach (['2026-01-31 23:59:59','2026-02-01 00:00:00',null,'2026-01-31 00:00:00'] as $i=>$paid) {
            DB::table('invoices')->insert([
                'order_id'=>$ids[$i],'invoice_number'=>'INV-'.$i,'type'=>$i===3?'inspection':'repair',
                'total_amount'=>['31.17','200.00','101.10','12.50'][$i],
                'status'=>$paid?'paid':'unpaid','issued_by'=>$manager->id,
                'issued_at'=>'2026-01-30 10:00:00','paid_at'=>$paid,
            ]);
        }
        $range = '?from='.$day.'&to='.$day;
        $ordersUrl = '/api/v1/reports/orders';
        $revenue = '/api/v1/reports/revenue';
        $this->getJson($ordersUrl.$range)->assertOk()->assertJsonPath('summary.total',3)
            ->assertJsonPath('summary.average_repair_time',3.75)->assertJsonCount(3,'data');
        $this->getJson($revenue.$range)->assertOk()->assertJsonPath('summary.paid_invoices',2)
            ->assertJsonPath('summary.revenue','43.67')->assertJsonCount(2,'data');
        $this->getJson($revenue.'?to='.$day)->assertJsonPath('summary.revenue','43.67');
        $this->getJson($revenue.'?from=2026-02-01')->assertJsonPath('summary.revenue','200.00');
        $this->getJson($ordersUrl.'?from=2027-01-01')->assertJsonPath('summary.total',0)
            ->assertJsonPath('summary.average_repair_time',null);
        $this->getJson($ordersUrl.'?from=2026-02-01&to='.$day)->assertUnprocessable();
        $this->assertPdfText($this->get($ordersUrl.$range.'&format=pdf')->assertOk()->getContent(),'3.75');
        $this->assertPdfText($this->get($revenue.'/pdf'.$range)->assertOk()->getContent(),'43.67');
    }

    public function test_stock_value_and_empty_parts_in_both_exports(): void
    {
        $this->login('manager');
        $path = '/api/v1/reports/stock';
        $this->getJson($path)->assertOk()->assertJsonPath('summary.stock_value','0.00');
        DB::table('spare_parts')->insert([
            ['name'=>'Cable','quantity'=>3,'unit_price'=>'12.34'],
            ['name'=>'Battery','quantity'=>0,'unit_price'=>'98.00'],
            ['name'=>'Fan','quantity'=>1,'unit_price'=>'2.35'],
        ]);
        DB::table('spare_parts')->insert([
            ['name'=>'Archived spare','quantity'=>4,'unit_price'=>'50.00','is_active'=>false],
            ['name'=>'Archived empty','quantity'=>0,'unit_price'=>'18.50','is_active'=>false],
        ]);
        $this->getJson($path)->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonMissing(['name'=>'Archived spare'])->assertJsonMissing(['name'=>'Archived empty'])
            ->assertJsonPath('summary.stock_value','39.37')
            ->assertJsonPath('summary.out_of_stock',1)->assertJsonPath('data.0.stock_value','37.02')
            ->assertJsonPath('data.1.out_of_stock',true)->assertJsonPath('data.0.out_of_stock',false);
        foreach (['en','ar'] as $lang) {
            $pdf = $this->withHeader('Accept-Language',$lang)->get($path.'?format=pdf')
                ->assertOk()->assertHeader('Content-Type','application/pdf')->getContent();
            $this->assertPdfText($pdf, '39.37');
            $text = (new \Smalot\PdfParser\Parser())->parseContent($pdf)->getText();
            $this->assertStringNotContainsString('Archived', $text);
        }
    }
}
