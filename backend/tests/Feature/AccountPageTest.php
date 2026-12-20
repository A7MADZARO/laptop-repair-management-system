<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    private const HTML = ['Accept' => 'text/html'];

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function testArabicVerificationAndReplayWithEnglishBrowser(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $data = ['name' => 'Customer', 'phone' => '0591112222', 'email' => 'user@example.test',
            'password' => 'test-password', 'password_confirmation' => 'test-password'];
        $this->postJson('/api/v1/auth/register', $data, ['Accept-Language' => 'ar'])->assertCreated();
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('تأكيد بريدك الإلكتروني', $mail->getSubject());
        $link = substr($mail->getTextBody(), strpos($mail->getTextBody(), 'http'));
        $this->get($link, self::HTML + ['Accept-Language' => 'en'])->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Content-Language', 'ar')
            ->assertSee('dir="rtl"', false)->assertSee('تم تأكيد بريدك الإلكتروني')
            ->assertSee('href="/"', false)->assertSee('تسجيل الدخول')->assertDontSee('signature=');
        $this->get($link, self::HTML)->assertConflict()->assertSee('لم يعد الرابط متاحًا');
        $this->getJson($link)->assertConflict();
    }

    public function testOnlyExpiredVerificationOffersRecoveryAndResendIsGeneric(): void
    {
        $link = URL::temporarySignedRoute('verify-email', now()->subMinute(), ['id' => 123]);
        $this->get($link.'&extra=1', self::HTML)->assertForbidden()
            ->assertSee('Invalid link')->assertDontSee('<form', false);
        $this->get($link, self::HTML)->assertForbidden()
            ->assertSee('Link expired')->assertSee('Resend verification link');
        $path = '/api/v1/auth/resend-verification';
        $this->post($path, ['email' => 'bad'], self::HTML)->assertUnprocessable()->assertSee('valid email');
        $this->post($path, ['email' => 'unknown@example.test', 'lang' => 'ar'], self::HTML)
            ->assertStatus(202)->assertSee('استلمنا طلبك')->assertDontSee('unknown@example.test');
        $this->postJson($path, ['email' => 'unknown@example.test'])->assertStatus(202)
            ->assertExactJson(['message' => 'If eligible, a verification link will be sent.']);
    }

    public static function invitations(): array
    {
        return [
            'staff' => ['employee.activate', 'staff', 'en', 'Set your password', 'Account activated'],
            'walk-in' => ['customer.activate', 'customer', 'ar', 'أنشئ كلمة مرور', 'تم تفعيل حسابك'],
        ];
    }

    #[DataProvider('invitations')]
    public function testSignedFormValidationAndSingleUse(string $route, string $role, string $lang, string $title, string $result): void
    {
        $user = User::create(['name' => 'New user', 'email' => 'new@example.test', 'role' => $role, 'is_active' => true]);
        $params = ['id' => $user->id, 'lang' => $lang];
        $url = URL::temporarySignedRoute($route, now()->addDay(), $params);
        $password = 'sample-password';
        $form = ['password' => $password, 'password_confirmation' => $password];
        $this->get(URL::temporarySignedRoute($route, now()->subMinute(), $params), self::HTML)
            ->assertForbidden()->assertDontSee('<form', false);
        $this->get($url, self::HTML)->assertOk()->assertSee($title)->assertSee('autocomplete="new-password"', false);
        $this->post($url.'&extra=1', $form, self::HTML)->assertForbidden();
        $this->post($url, ['password' => $password], self::HTML)->assertUnprocessable()
            ->assertSee('role="alert"', false)->assertDontSee($password);
        $this->assertNull($user->fresh()->password_hash);
        $this->post($url, $form, self::HTML)->assertOk()->assertSee($result)->assertDontSee($password);
        $this->assertTrue(Hash::check($password, $user->fresh()->password_hash));
        // Check replay after the public rate-limit window, while the signature is still valid.
        $this->travel(61)->seconds();
        $this->get($url, self::HTML)->assertConflict()->assertDontSee('<form', false);
        $this->post($url, $form, self::HTML)->assertConflict();
        $this->travelBack();
    }
}
