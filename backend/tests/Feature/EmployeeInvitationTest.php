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
}
