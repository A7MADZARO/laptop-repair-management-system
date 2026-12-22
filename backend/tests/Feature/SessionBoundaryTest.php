<?php

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/OrderContractCase.php';

final class SessionBoundaryTest extends OrderContractCase
{
    public static function idleTimes(): array
    {
        return [
            'unused at limit' => [30, null, 200],
            'unused after limit' => [31, null, 401],
            'active at limit' => [90, 30, 200],
            'idle after limit' => [90, 31, 401],
        ];
    }

    #[DataProvider('idleTimes')]
    public function test_idle_time_uses_last_activity_or_issue_time(int $age, ?int $idle, int $expected): void
    {
        $this->freezeSecond();
        $token = $this->actor('customer')->createToken('idle');
        $record = $token->accessToken;
        $record->forceFill([
            'created_at' => now()->subMinutes($age),
            'last_used_at' => $idle === null ? null : now()->subMinutes($idle),
        ])->save();

        $this->withToken($token->plainTextToken)->getJson('/api/v1/auth/me')->assertStatus($expected);
        if ($expected === 401) {
            $this->assertDatabaseMissing('personal_access_tokens', ['id' => $record->id]);
        } else {
            $this->assertTrue($record->refresh()->last_used_at->equalTo(now()));
        }
    }

    public function test_sixth_failed_login_is_throttled_until_window_resets(): void
    {
        $this->freezeSecond();
        $login = fn () => $this->postJson('/api/v1/auth/login', [
            'email' => 'missing@example.test', 'password' => 'invalid-attempt',
        ]);
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $login()->assertUnauthorized();
        }
        $login()->assertTooManyRequests()->assertHeader('Retry-After');
        $this->travel(61)->seconds();
        $login()->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
