<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class TransitionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function test_all_pairs_preserve_state_on_rejection_and_record_each_success(): void
    {
        // Independent oracle, including self transitions and both terminal states.
        $allowed = [
            'Booked' => ['Received', 'Cancelled'],
            'Received' => ['Under Diagnosis', 'Cancelled'],
            'Under Diagnosis' => ['Waiting for Part', 'Under Repair', 'Unrepairable', 'Cancelled'],
            'Waiting for Part' => ['Under Repair', 'Cancelled'],
            'Under Repair' => ['Waiting for Part', 'Ready', 'Unrepairable', 'Cancelled'],
            'Ready' => ['Delivered'],
            'Unrepairable' => ['Delivered'],
            'Delivered' => [],
            'Cancelled' => [],
        ];
        foreach (['staff', 'technician', 'customer'] as $role) {
            $actors[$role] = User::create(['name' => $role, 'role' => $role,
                'email' => $role.'@example.test', 'is_active' => true, 'email_verified_at' => now()]);
            $tokens[$role] = $actors[$role]->createToken('matrix')->plainTextToken;
        }
        $staff = $actors['staff']->id;
        foreach ($allowed as $from => $targets) {
            foreach (array_keys($allowed) as $to) {
                $case = "$from -> $to";
                $device = DB::table('devices')->insertGetId(['serial_number' => $case,
                    'customer_id' => $actors['customer']->id, 'brand' => 'Dell', 'model' => 'XPS']);
                $id = DB::table('repair_orders')->insertGetId([
                    'order_number' => 'QA-'.$device, 'device_id' => $device, 'created_by' => $staff,
                    'technician_id' => $from === 'Booked' ? null : $actors['technician']->id,
                    'status' => $from, 'source' => 'online', 'fault_description' => 'Screen',
                ]);
                if (in_array($from, ['Ready', 'Unrepairable'], true)) {
                    DB::table('invoices')->insert(['order_id' => $id, 'invoice_number' => 'INV-'.$id,
                        'type' => $from === 'Ready' ? 'repair' : 'inspection', 'total_amount' => 20,
                        'issued_by' => $staff, 'status' => 'paid', 'paid_by' => $staff, 'paid_at' => now()]);
                }
                if ($from === 'Under Repair') {
                    DB::table('order_services')->insert(['order_id' => $id, 'custom_name' => 'Labour',
                        'price' => 20, 'added_by' => $actors['technician']->id]);
                }
                $role = $from === 'Booked' || in_array($to, ['Received', 'Cancelled', 'Delivered'], true)
                    ? 'staff' : 'technician';
                $this->app['auth']->forgetGuards();
                $this->withToken($tokens[$role]);
                $path = '/api/v1/orders/'.$id;
                $response = match ($to) {
                    'Cancelled' => $this->postJson($path.'/cancel', ['reason' => 'Returned']),
                    'Received' => $this->patchJson($path.'/confirm'),
                    default => $this->patchJson($path.'/status', ['status' => $to]),
                };
                $ok = in_array($to, $targets, true);
                $this->assertSame($ok ? 200 : 422, $response->status(), $case);
                if (!$ok) {
                    $response->assertJsonPath('code', 'INVALID_TRANSITION');
                }
                $this->assertDatabaseHas('repair_orders', ['id' => $id, 'status' => $ok ? $to : $from]);
                foreach (['order_status_history', 'email_notifications'] as $table) {
                    $this->assertSame((int) $ok, DB::table($table)->where('order_id', $id)->count(), $case);
                }
            }
        }
    }
}
