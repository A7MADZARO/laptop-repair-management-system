<?php

use App\Models\Device;
use App\Models\RepairOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

abstract class OrderContractCase extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function actor(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => "$role@example.test",
            'role' => $role, 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    protected function authenticate(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('contract')->plainTextToken);
    }

    protected function orderFor(User $customer, string $status, array $attributes = []): RepairOrder
    {
        $number = 'QA-'.(Device::count() + 1);
        $device = Device::create([
            'customer_id' => $customer->id, 'brand' => 'Test', 'model' => 'A', 'serial_number' => $number,
        ]);
        return RepairOrder::create($attributes + [
            'device_id' => $device->id, 'order_number' => $number, 'status' => $status,
            'source' => 'online', 'created_by' => $customer->id, 'fault_description' => 'No power',
        ]);
    }
}
