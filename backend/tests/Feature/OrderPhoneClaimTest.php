<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

final class OrderPhoneClaimTest extends TestCase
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

    public function test_phone_filter_respects_visibility_and_claim_lock(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $search = $path.'?search=973214&unassigned=1';
        $this->getJson($search)->assertOk()->assertJsonPath('data.0.id',$id);
        $this->getJson($path.'?search=888888')->assertJsonCount(0,'data');
        $tech = $this->login('technician');
        $this->getJson($search)->assertJsonPath('data.0.id',$id);
        $this->patchJson($url.'/claim')->assertOk();
        $this->getJson($search)->assertJsonCount(0,'data');
        $other = User::create(['name'=>'Other','email'=>'other@example.test','role'=>'technician','is_active'=>true,'email_verified_at'=>now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken);
        $this->getJson($path.'?search=973214')->assertJsonCount(0,'data');
        $this->patchJson($url.'/claim')->assertConflict()
            ->assertJsonPath('message','This order has already been claimed or assigned.');
        $this->assertDatabaseHas('repair_orders',['id'=>$id,'technician_id'=>$tech->id]);
    }
}
