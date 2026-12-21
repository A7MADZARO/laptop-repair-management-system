<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

final class InstalledPartTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__ . '/../../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    private function loginAs(User $actor): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($actor->createToken('inventory')->plainTextToken);
    }

    public static function outcomes(): array
    {
        return [
            'staff cancellation' => ['Cancelled'],
            'technician diagnosis' => ['Unrepairable'],
        ];
    }

    #[DataProvider('outcomes')]
    public function testRecordedPartsRemainConsumedAfterClosure(string $outcome): void
    {
        foreach (['customer', 'staff', 'technician'] as $role) {
            $users[$role] = User::create([
                'name' => $role,
                'email' => $role . '@example.test',
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
        $this->loginAs($users['staff']);
        $id = $this->postJson('/api/v1/orders', [
            'customer_id' => $users['customer']->id,
            'device' => ['brand' => 'Test', 'model' => 'Unit', 'serial_number' => 'STOCK-001'],
            'fault_description' => 'Intermittent power',
        ])->assertCreated()->json('data.id');
        $path = '/api/v1/orders/' . $id;
        $this->patchJson($path . '/assign', ['technician_id' => $users['technician']->id])->assertOk();
        $this->loginAs($users['technician']);
        $this->patchJson($path . '/status', ['status' => 'Under Diagnosis'])->assertOk();
        $this->patchJson($path . '/status', ['status' => 'Under Repair'])->assertOk();
        $part = DB::table('spare_parts')->insertGetId(['name' => 'Cable', 'quantity' => 5, 'unit_price' => 12]);
        $line = ['part_id' => $part, 'quantity' => 2];
        $parts = $path . '/parts';
        $removed = $this->postJson($parts, $line)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('spare_parts', ['id' => $part, 'quantity' => 3]);
        $this->deleteJson($parts . '/' . $removed)->assertNoContent();
        $this->assertDatabaseHas('spare_parts', ['id' => $part, 'quantity' => 5]);
        $kept = $this->postJson($parts, $line)->assertCreated()->json('data.id');

        if ($outcome === 'Cancelled') {
            $this->loginAs($users['staff']);
            $this->postJson($path . '/cancel', ['reason' => 'Customer request'])->assertOk();
        } else {
            $this->patchJson($path . '/status', ['status' => $outcome])->assertOk();
        }

        $this->assertDatabaseHas('repair_orders', ['id' => $id, 'status' => $outcome]);
        $this->loginAs($users['technician']);
        $this->deleteJson($parts . '/' . $kept)->assertConflict();
        $this->loginAs($users['staff']);
        $this->postJson($path . '/invoice')->assertCreated()
            ->assertJsonPath('data.type', 'inspection')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.item_type', 'inspection_fee');
        $this->assertDatabaseHas('order_parts', ['id' => $kept, 'order_id' => $id] + $line);
        $this->assertDatabaseHas('spare_parts', ['id' => $part, 'quantity' => 3]);
    }
}
