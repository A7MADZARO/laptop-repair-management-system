<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

final class BookingSerialTest extends TestCase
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

    public function test_serial_reuse_preserves_ownership_and_rejects_open_orders(): void
    {
        $owner = $this->login('customer');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $order = $this->postJson($path, $fields)->assertCreated()->assertJsonPath('data.status','Booked')->json('data');
        $this->postJson($path, $fields)->assertConflict();
        $this->postJson($path.'/'.$order['id'].'/cancel', ['reason'=>'Reschedule'])->assertOk();
        $fields['device']['model'] = 'Different';
        $this->postJson($path, $fields)->assertCreated()->assertJsonPath('data.device_id',$order['device_id']);
        $other = User::create(['name'=>'Other','email'=>'other@example.test','role'=>'customer','is_active'=>true,'email_verified_at'=>now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken);
        $this->postJson($path, $fields)->assertConflict()->assertJsonMissingPath('order_number');
        $this->assertDatabaseCount('devices',1);
        $this->assertDatabaseCount('repair_orders',2);
        $this->assertDatabaseHas('devices',['customer_id'=>$owner->id,'model'=>'Latitude']);
    }
}
