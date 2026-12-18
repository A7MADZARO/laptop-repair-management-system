<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;

final class VerificationWindowTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function test_issued_links_on_both_sides_of_the_24_hour_limit(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $this->freezeSecond();
        $sent = now();
        $password = bin2hex(random_bytes(12)).'Qa7!';
        foreach (['early', 'late'] as $key) {
            $data = ['name' => 'Customer', 'phone' => $key === 'early' ? '0590001001' : '0590001002',
                'email' => $key.'@example.test', 'password' => $password, 'password_confirmation' => $password];
            $ids[$key] = $this->postJson('/api/v1/auth/register', $data)
                ->assertCreated()->assertJsonPath('data.email_verified', false)->json('data.id');
            $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
            $links[$key] = trim(substr($mail->getTextBody(), strlen('Verify your account: ')));
        }

        $this->travelTo($sent->copy()->addDay()->subSecond());
        $this->getJson($links['early'])->assertOk();
        $this->getJson($links['early'])->assertConflict();

        $this->travelTo($sent->copy()->addDay()->addSecond());
        $this->get($links['late'], ['Accept' => 'text/html'])->assertForbidden()
            ->assertSee('Resend verification link');
        $this->assertDatabaseHas('users', ['id' => $ids['late'], 'email_verified_at' => null]);
        $this->postJson('/api/v1/auth/resend-verification', ['email' => 'late@example.test'])->assertStatus(202);
        $new = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->getJson(trim(substr($new->getTextBody(), strlen('Verify your account: '))))->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => 'late@example.test', 'password' => $password])
            ->assertOk()->assertJsonPath('user.id', $ids['late']);
        $this->travelBack();
    }
}
