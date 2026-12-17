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
        $this->postJson('/api/v1/auth/register', $data)->assertUnprocessable()
            ->assertJsonPath('code','VALIDATION_ERROR')->assertJsonPath('errors.email.0','This email is already registered');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('email_notifications',['user_id'=>$id,'type'=>'verification','attempts'=>1,'status'=>'sent']);
        $expired = URL::temporarySignedRoute('verify-email', now()->subMinute(), ['id' => $id]);
        $resend = '/api/v1/auth/resend-verification';
        $this->getJson($expired)->assertForbidden()->assertJsonPath('code','VERIFICATION_EXPIRED')
            ->assertJsonPath('resend_url',$resend);
        $this->get($expired,['Accept'=>'text/html'])->assertForbidden()
            ->assertSee('Link expired')->assertSee('action="'.$resend.'"',false);
        $this->getJson($expired.'&tampered=1')->assertForbidden()->assertJsonMissingPath('resend_url');
        $this->assertDatabaseHas('users',['id'=>$id,'email_verified_at'=>null]);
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

    public function test_mail_failure_is_bounded_logged_and_recoverable(): void
    {
        Mail::shouldReceive('raw')->times(3)
            ->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Test transport offline'));
        $data = ['email'=>'retry@example.test','name'=>'Retry','phone'=>'0590000333',
            'password'=>'Retry1234','password_confirmation'=>'Retry1234'];
        $id = $this->postJson('/api/v1/auth/register',$data)->assertCreated()
            ->assertJsonPath('data.email_verified',false)
            ->assertJsonPath('resend_url','/api/v1/auth/resend-verification')->json('data.id');
        $this->assertDatabaseHas('email_notifications',[
            'user_id'=>$id,'type'=>'verification','attempts'=>3,'status'=>'failed','sent_at'=>null,
        ]);
        $this->assertDatabaseHas('users',['id'=>$id,'email_verified_at'=>null]);
        $this->postJson('/api/v1/auth/login',$data)->assertForbidden();
    }
}
