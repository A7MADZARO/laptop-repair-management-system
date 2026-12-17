<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class WalkInSerialTest extends TestCase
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

    public function test_intake_returns_open_number_only_for_matching_owner(): void
    {
        $customer = $this->login('customer');
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $fields['customer_id'] = $customer->id;
        $order = $this->postJson($path, $fields)->assertCreated()->assertJsonPath('data.status','Received')->json('data');
        $this->postJson($path, $fields)->assertConflict()->assertJsonPath('order_number',$order['order_number']);
        $this->postJson($path, ['device_id'=>$order['device_id'],'customer_id'=>$customer->id,'fault_description'=>'Again'])
            ->assertConflict()->assertJsonPath('order_number',$order['order_number']);
        $other = User::create(['name'=>'Other','role'=>'customer','is_active'=>true]);
        $this->postJson($path, ['customer_id'=>$other->id]+$fields)->assertConflict()->assertJsonMissingPath('order_number');
        DB::table('repair_orders')->where('id',$order['id'])->update(['status'=>'Delivered']);
        $this->postJson($path, $fields)->assertCreated()->assertJsonPath('data.device_id',$order['device_id']);
        $this->assertDatabaseCount('devices',1);
        $this->assertDatabaseCount('repair_orders',2);
    }
}
