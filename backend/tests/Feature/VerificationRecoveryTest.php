<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

final class VerificationRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function testResendExpiryAndCrossRouteReplay(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $data = ['email' => 'new@example.test', 'name' => 'Test', 'phone' => '0590000000',
            'password' => 'TestPass123', 'password_confirmation' => 'TestPass123'];
        $id = $this->postJson('/api/v1/auth/register', $data)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/auth/register', $data)->assertUnprocessable();
        $expired = URL::temporarySignedRoute('verify-email', now()->subMinute(), ['id' => $id]);
        $this->getJson($expired)->assertForbidden();
        $resend = '/api/v1/auth/resend-verification';
        $this->postJson($resend, ['email' => 'unknown@example.test'])->assertStatus(202);
        $this->postJson($resend, $data)->assertStatus(202);
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $url = substr($messages->last()->getOriginalMessage()->getTextBody(), strlen('Verify your account: '));
        $this->postJson('/api/v1/auth/verify-email', ['token' => $url])->assertOk();
        $this->getJson($url)->assertConflict();
        $this->postJson($resend, $data)->assertStatus(202);
        $this->assertCount(2, Mail::mailer('array')->getSymfonyTransport()->messages());
    }
}
