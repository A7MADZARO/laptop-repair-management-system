<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
public function up(): void {
Schema::create('users', function(Blueprint $t) { $t->id(); $t->string('name'); $t->string('email')->nullable()->unique(); $t->string('phone')->nullable(); $t->string('password_hash')->nullable(); $t->enum('role',['customer','technician','staff','manager']); $t->boolean('is_active')->default(true); $t->timestamp('email_verified_at')->nullable(); $t->timestamp('created_at')->useCurrent(); });
Schema::create('devices', function(Blueprint $t) { $t->id(); $t->foreignId('customer_id')->constrained('users'); $t->string('brand'); $t->string('model'); $t->string('serial_number')->unique(); $t->timestamp('created_at')->useCurrent(); });
Schema::create('repair_orders', function(Blueprint $t) { $t->id(); $t->string('order_number')->unique(); $t->foreignId('device_id')->constrained('devices'); $t->foreignId('created_by')->constrained('users'); $t->foreignId('technician_id')->nullable()->constrained('users'); $t->enum('status',['Booked','Received','Under Diagnosis','Waiting for Part','Under Repair','Ready','Unrepairable','Delivered','Cancelled']); $t->enum('source',['online','walk_in']); $t->text('fault_description'); $t->text('cancel_reason')->nullable(); $t->timestamp('created_at')->useCurrent(); $t->timestamp('received_at')->nullable(); $t->timestamp('updated_at')->nullable(); });
Schema::create('order_status_history', function(Blueprint $t) { $t->id(); $t->foreignId('order_id')->constrained('repair_orders'); $t->string('from_status')->nullable(); $t->string('to_status'); $t->foreignId('changed_by')->nullable()->constrained('users'); $t->timestamp('changed_at')->useCurrent(); });
Schema::create('order_notes', function(Blueprint $t) { $t->id(); $t->foreignId('order_id')->constrained('repair_orders'); $t->foreignId('technician_id')->constrained('users'); $t->text('note'); $t->timestamp('created_at')->useCurrent(); });
Schema::create('spare_parts', function(Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->unsignedInteger('quantity'); $t->decimal('unit_price',10,2); $t->boolean('is_active')->default(true); });
Schema::create('order_parts', function(Blueprint $t) { $t->id(); $t->foreignId('order_id')->constrained('repair_orders'); $t->foreignId('part_id')->constrained('spare_parts'); $t->unsignedInteger('quantity'); $t->decimal('unit_price',10,2); });
Schema::create('services', function(Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->decimal('approx_price',10,2); $t->boolean('is_active')->default(true); });
Schema::create('order_services', function(Blueprint $t) { $t->id(); $t->foreignId('order_id')->constrained('repair_orders'); $t->foreignId('service_id')->nullable()->constrained('services'); $t->string('custom_name')->nullable(); $t->decimal('price',10,2); $t->text('price_note')->nullable(); $t->foreignId('added_by')->constrained('users'); });
Schema::create('invoices', function(Blueprint $t) { $t->id(); $t->string('invoice_number')->unique(); $t->foreignId('order_id')->unique()->constrained('repair_orders'); $t->enum('type',['repair','inspection']); $t->decimal('total_amount',10,2); $t->enum('status',['unpaid','paid'])->default('unpaid'); $t->foreignId('issued_by')->constrained('users'); $t->timestamp('issued_at')->useCurrent(); $t->foreignId('paid_by')->nullable()->constrained('users'); $t->timestamp('paid_at')->nullable(); });
Schema::create('invoice_items', function(Blueprint $t) { $t->id(); $t->foreignId('invoice_id')->constrained('invoices'); $t->enum('item_type',['part','service','inspection_fee']); $t->string('description'); $t->unsignedInteger('quantity'); $t->decimal('unit_price',10,2); });
Schema::create('email_notifications', function(Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained('users'); $t->foreignId('order_id')->nullable()->constrained('repair_orders'); $t->enum('type',['verification','set_password','status_change','cancellation']); $t->enum('status',['queued','sent','failed']); $t->unsignedTinyInteger('attempts')->default(0); $t->timestamp('sent_at')->nullable(); });
Schema::create('settings', function(Blueprint $t) { $t->string('key')->primary(); $t->string('value'); });
if (DB::getDriverName() === 'mysql') {
DB::statement('ALTER TABLE spare_parts ADD CONSTRAINT chk_spare_parts CHECK (quantity >= 0 AND unit_price >= 0)');
DB::statement('ALTER TABLE order_parts ADD CONSTRAINT chk_order_parts CHECK (quantity > 0 AND unit_price >= 0)');
DB::statement('ALTER TABLE services ADD CONSTRAINT chk_services CHECK (approx_price >= 0)');
DB::statement('ALTER TABLE order_services ADD CONSTRAINT chk_order_services CHECK (price >= 0 AND (service_id IS NOT NULL OR custom_name IS NOT NULL))');
DB::statement('ALTER TABLE email_notifications ADD CONSTRAINT chk_email_notifications CHECK (attempts <= 3)');
}
}
public function down(): void {
Schema::dropIfExists('settings');
Schema::dropIfExists('email_notifications');
Schema::dropIfExists('invoice_items');
Schema::dropIfExists('invoices');
Schema::dropIfExists('order_services');
Schema::dropIfExists('services');
Schema::dropIfExists('order_parts');
Schema::dropIfExists('spare_parts');
Schema::dropIfExists('order_notes');
Schema::dropIfExists('order_status_history');
Schema::dropIfExists('repair_orders');
Schema::dropIfExists('devices');
Schema::dropIfExists('users');
}
};
