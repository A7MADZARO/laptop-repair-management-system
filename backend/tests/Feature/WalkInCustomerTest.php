<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;

final class WalkInCustomerTest extends TestCase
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

    public function test_walk_in_matching_and_password_setup(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $this->login('staff');
        $path = '/api/v1/customers';
        $fields = ['name'=>'Ada', 'phone'=>'0591234567', 'email'=>'ada@example.test'];
        $id = $this->postJson($path, $fields)->assertCreated()->json('data.id');
        foreach (['phone'=>'0591111111', 'email'=>'other@example.test'] as $key=>$value) {
            $this->postJson($path, [$key=>$value]+$fields)->assertOk()->assertJsonPath('data.id', $id);
        }
        $this->postJson($path, ['name'=>'Ben','phone'=>'0592222222'])->assertCreated();
        $this->postJson($path, ['phone'=>'0592222222']+$fields)->assertConflict();
        $this->postJson($path, ['email'=>'staff@example.test']+$fields)->assertUnprocessable();
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $body = $messages->first()->getOriginalMessage()->getTextBody();
        $url = substr($body, strpos($body, 'http'));
        $password = ['password'=>'test-password','password_confirmation'=>'test-password'];
        $this->get($url)->assertOk();
        $this->postJson($url, $password)->assertOk();
        $this->postJson($url, $password)->assertConflict();
        $this->assertNotNull(User::findOrFail($id)->email_verified_at);
    }
}
