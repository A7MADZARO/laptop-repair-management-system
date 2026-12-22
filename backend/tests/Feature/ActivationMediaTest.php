<?php

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/OrderContractCase.php';

final class ActivationMediaTest extends OrderContractCase
{
    public static function links(): array
    {
        return [['customer.activate', 'customer'], ['employee.activate', 'technician']];
    }

    #[DataProvider('links')]
    public function test_json_clients_receive_an_html_form_but_json_submission_results(string $route, string $role): void
    {
        $user = $this->actor($role);
        $user->update(['email_verified_at' => null]);
        $url = URL::temporarySignedRoute($route, now()->addDay(), ['id' => $user->id, 'lang' => 'ar']);
        $password = Str::random(16);
        $form = ['password' => $password, 'password_confirmation' => $password];

        $this->getJson($url)->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertHeader('Content-Language', 'ar')->assertSee('<form', false);
        $this->postJson(str_replace('lang=ar', 'lang=en', $url), $form)
            ->assertForbidden()->assertHeader('Content-Type', 'application/json');
        $this->postJson($url, ['password' => $password])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
        $this->assertNull($user->refresh()->password_hash);
        $this->postJson($url, $form)->assertOk()->assertExactJson(['message' => 'Account activated']);
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertSame('bcrypt', password_get_info($user->password_hash)['algoName']);
        $this->assertGreaterThanOrEqual(10, password_get_info($user->password_hash)['options']['cost']);

        $this->travel(61)->seconds();
        $this->getJson($url)->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->postJson($url, $form)->assertConflict()->assertHeader('Content-Type', 'application/json');
    }
}
