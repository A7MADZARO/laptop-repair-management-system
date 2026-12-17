<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;

final class EmployeeInvitationTest extends TestCase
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

    public function test_manager_creation_sends_one_usable_invite_per_employee(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $this->login('manager');
        foreach (['employees' => 'staff', 'users' => 'technician'] as $path => $role) {
            $fields = ['name' => 'Employee', 'email' => $role.'@example.test', 'phone' => '0591234567', 'role' => $role];
            $id = $this->postJson('/api/v1/'.$path, $fields)->assertCreated()->json('data.id');
            $this->postJson('/api/v1/'.$path, $fields)->assertUnprocessable();
            $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
            $this->assertSame($fields['email'], $message->getTo()[0]->getAddress());
            $url = substr($message->getTextBody(), strpos($message->getTextBody(), 'http'));
            $password = ['password' => 'test-password', 'password_confirmation' => 'test-password'];
            $this->postJson($url, $password)->assertOk();
            $this->postJson($url, $password)->assertConflict();
            $this->assertNotNull(User::findOrFail($id)->email_verified_at);
        }
        $this->assertCount(2, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_manager_filters_employees_and_keeps_order_history_when_deactivating(): void
    {
        $manager = $this->login('manager');
        $staff = $this->login('staff');
        $customer = User::create(['name'=>'Owner','role'=>'customer','is_active'=>true]);
        $id = $this->postJson('/api/v1/orders', [
            'customer_id'=>$customer->id, 'fault_description'=>'Screen',
            'device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'EMP-48'],
        ])->assertCreated()->json('data.id');
        $url = '/api/v1/orders/'.$id;
        $this->getJson('/api/v1/users')->assertForbidden();
        $tech = $this->login('technician');
        $this->getJson('/api/v1/employees')->assertForbidden();
        $this->patchJson('/api/v1/users/'.$staff->id.'/status',['is_active'=>false])->assertForbidden();
        $number = $this->patchJson($url.'/claim')->assertOk()->json('data.order_number');
        $this->patchJson($url.'/status',['status'=>'under_diagnosis'])->assertOk();
        $this->postJson($url.'/notes',['note'=>'Display checked'])->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withToken($manager->createToken('test')->plainTextToken);

        $this->getJson('/api/v1/users?role=technician&is_active=1')
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$tech->id)
            ->assertJsonPath('data.0.open_order_numbers.0',$number)
            ->assertJsonPath('meta.total',1);
        $this->getJson('/api/v1/employees?role=staff')->assertJsonPath('data.0.id',$staff->id)
            ->assertJsonCount(1,'data')->assertJsonMissingPath('data.0.deactivation_warning');
        $this->getJson('/api/v1/users?per_page=1&page=2')->assertJsonPath('meta.total',2)
            ->assertJsonPath('meta.current_page',2)->assertJsonCount(1,'data');
        $this->getJson('/api/v1/users?role=customer')->assertUnprocessable();
        $endpoint = '/api/v1/users/'.$tech->id.'/status';
        $this->patchJson($endpoint,['is_active'=>false])->assertOk();
        $this->assertSame(0, $tech->tokens()->count());
        $this->getJson('/api/v1/users?is_active=false')->assertJsonCount(1,'data')
            ->assertJsonPath('data.0.id',$tech->id);
        $this->getJson('/api/v1/users?role=technician&is_active=1')->assertJsonCount(0,'data');
        $this->getJson($url)->assertJsonPath('data.technician_id',$tech->id)
            ->assertJsonPath('data.notes.0.note','Display checked')
            ->assertJsonPath('data.notes.0.technician_name',$tech->name);
        $this->patchJson($endpoint,['is_active'=>true])->assertOk();
        $this->getJson('/api/v1/employees?role=technician&is_active=true')
            ->assertJsonPath('data.0.id',$tech->id);
    }
}
