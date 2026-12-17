<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class CatalogSnapshotTest extends TestCase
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

    public function test_retiring_service_does_not_change_issued_invoice(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $catalog = '/api/v1/services';
        $service = DB::table('services')->insertGetId(['name'=>'Cable','approx_price'=>35,'is_active'=>true]);
        $tech = $this->login('technician');
        $this->getJson($catalog)->assertJsonFragment(['name'=>'Cable']);
        $this->patchJson($url.'/claim')->assertOk();
        $this->patchJson($url.'/status',['status'=>'under_diagnosis'])->assertOk();
        $this->postJson($url.'/services',['service_id'=>$service,'price'=>35])->assertCreated();
        $this->patchJson($url.'/status',['status'=>'under_repair'])->assertOk();
        $this->patchJson($url.'/status',['status'=>'ready'])->assertOk();
        $this->login('manager');
        $invoice = $this->postJson($url.'/invoice')->assertCreated()->json('data.id');
        $this->putJson($catalog.'/'.$service,['name'=>'Retired cable','approx_price'=>99,'is_active'=>false])->assertOk();
        $this->getJson($catalog)->assertJsonFragment(['name'=>'Retired cable']);
        foreach ([$tech,$customer] as $viewer) {
            $this->app['auth']->forgetGuards();
            $this->withToken($viewer->createToken('test')->plainTextToken);
            $this->getJson($catalog)->assertOk()->assertJsonMissing(['name'=>'Retired cable']);
        }
        $this->getJson('/api/v1/invoices/'.$invoice)->assertOk()
            ->assertJsonPath('data.total_amount','35.00')->assertJsonPath('data.items.0.description','Cable');
    }

    public function test_inspection_fee_is_frozen_at_issue(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $this->login('technician');
        $this->patchJson($url.'/claim')->assertOk();
        $this->patchJson($url.'/status',['status'=>'under_diagnosis'])->assertOk();
        $this->patchJson($url.'/status',['status'=>'unrepairable'])->assertOk();
        $this->login('manager');
        DB::table('settings')->updateOrInsert(['key'=>'inspection_fee'],['value'=>'12.50']);
        $invoice = $this->postJson($url.'/invoice')->assertCreated()->json('data.id');
        DB::table('settings')->where('key','inspection_fee')->update(['value'=>'20']);
        $this->getJson('/api/v1/invoices/'.$invoice)->assertOk()->assertJsonPath('data.total_amount','12.50');
    }
}
