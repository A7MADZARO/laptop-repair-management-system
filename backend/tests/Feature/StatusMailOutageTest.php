<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class StatusMailOutageTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    // Extends the no-address case in Ahmad Zaro's backend-main-7ed10bb5 audit.
    public function test_unreachable_smtp_stops_at_three_and_skips_guests(): void
    {
        config(['mail.default' => 'offline', 'mail.from.address' => 'shop@example.test',
            'mail.mailers.offline' => ['transport' => 'smtp', 'host' => '127.0.0.1',
                'port' => 1, 'timeout' => 1]]);
        $staff = User::create(['role' => 'staff', 'name' => 'Desk', 'is_active' => true,
            'email' => 'desk@example.test', 'email_verified_at' => now()]);
        $this->withToken($staff->createToken('test')->plainTextToken);
        foreach ([null, 'owner@example.test'] as $index => $email) {
            $user = User::create(['role' => 'customer', 'name' => 'Walk in',
                'email' => $email, 'is_active' => true]);
            $id = $this->postJson('/api/v1/orders', ['customer_id' => $user->id,
                'device' => ['brand' => 'Dell', 'model' => 'XPS', 'serial_number' => 'QA-'.$index],
                'fault_description' => 'Screen'])->assertCreated()->json('data.id');
            $this->postJson('/api/v1/orders/'.$id.'/cancel', ['reason' => 'Returned'])->assertOk();
            $this->assertDatabaseHas('repair_orders', ['id' => $id, 'status' => 'Cancelled']);
            $this->assertDatabaseCount('email_notifications', $email ? 2 : 0);
        }

        for ($run = 1; $run <= 4; $run++) {
            $this->artisan('notifications:send')->assertExitCode(0);
            foreach (['Received', 'Cancelled'] as $status) {
                $this->assertDatabaseHas('email_notifications', [
                    'order_id' => $id, 'order_status' => $status, 'attempts' => min(3, $run),
                    'status' => $run < 3 ? 'queued' : 'failed', 'sent_at' => null,
                ]);
            }
            $this->assertDatabaseHas('repair_orders', ['id' => $id, 'status' => 'Cancelled']);
        }
    }
}
