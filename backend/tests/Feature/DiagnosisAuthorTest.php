<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

final class DiagnosisAuthorTest extends TestCase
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

    public function test_only_assigned_technician_can_change_or_annotate(): void
    {
        $customer = $this->login('customer');
        $customer->update(['phone'=>'0597321456']);
        $this->login('staff');
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $id = $this->postJson($path, ['customer_id'=>$customer->id]+$fields)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $tech = $this->login('technician');
        $this->patchJson($url.'/claim')->assertOk();
        $this->patchJson($url.'/status',['status'=>'under_diagnosis'])->assertOk();
        $note = $this->postJson($url.'/notes',['note'=>'Loose cable','technician_id'=>$customer->id])
            ->assertCreated()->assertJsonPath('data.technician_name',$tech->name)
            ->assertJsonPath('data.technician_id',$tech->id)->json('data');
        $this->assertNotEmpty($note['created_at']);
        $this->getJson($url)->assertJsonPath('data.notes.0.technician_name',$tech->name)
            ->assertJsonPath('data.notes.0.created_at',$note['created_at']);
        $other = User::create(['name'=>'Other','email'=>'other@example.test','role'=>'technician','is_active'=>true,'email_verified_at'=>now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken);
        $this->postJson($url.'/notes',['note'=>'Unauthorized'])->assertForbidden();
        $this->patchJson($url.'/status',['status'=>'under_repair'])->assertNotFound();
        $this->assertDatabaseCount('order_notes',1);
        $this->assertDatabaseHas('repair_orders',['id'=>$id,'status'=>'Under Diagnosis']);
        $this->app['auth']->forgetGuards();
        $this->withToken($customer->createToken('test')->plainTextToken);
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.notes');
    }
}
