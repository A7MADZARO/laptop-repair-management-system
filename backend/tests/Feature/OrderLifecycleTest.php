<?php
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
final class OrderLifecycleTest extends TestCase {
 use RefreshDatabase;
 public function createApplication(){
 $app=require __DIR__.'/../../bootstrap/app.php';
 $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
 return $app;
 }
 private function actor(string $role): User {
 return User::create(['name'=>$role,'email'=>$role.'@example.test','phone'=>'0590000000','password_hash'=>Hash::make('test-password'),'role'=>$role,'is_active'=>true,'email_verified_at'=>now()]);
 }
 private function asActor(User $u):void {
 $this->app['auth']->forgetGuards();
 $this->withToken($u->createToken('test')->plainTextToken);
 }
 public function testRepairLifecycle():void {
 $customer=$this->actor('customer');$staff=$this->actor('staff');$tech=$this->actor('technician');
 $this->asActor($customer);
 $id=$this->postJson('/api/v1/orders',['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'TEST-001'],'fault_description'=>'Broken screen'])->assertCreated()->json('data.id');
 $url='/api/v1/orders/'.$id;
 $this->patchJson($url.'/status',['status'=>'cancelled'])->assertUnprocessable();
 $this->asActor($staff);
 $this->patchJson($url.'/confirm')->assertOk();
 $this->patchJson($url.'/assign',['technician_id'=>$tech->id])->assertOk();
 $this->asActor($tech);
 $this->patchJson($url.'/status',['status'=>'waiting_for_part'])->assertUnprocessable();
 $this->patchJson($url.'/status',['status'=>'under_diagnosis'])->assertOk();
 $this->patchJson($url.'/status',['status'=>'waiting_for_part'])->assertOk()->assertJsonPath('data.status','Waiting for Part');
 $this->getJson('/api/v1/orders?status=waiting_for_part')->assertOk()->assertJsonPath('data.0.id',$id);
 $this->patchJson($url.'/status',['status'=>'under_repair'])->assertOk();
 $this->patchJson($url.'/status',['status'=>'Waiting for Part'])->assertOk()->assertJsonPath('data.status','Waiting for Part');
 $this->patchJson($url.'/status',['status'=>'under_repair'])->assertOk();
 $inactiveService = \Illuminate\Support\Facades\DB::table('services')->insertGetId(['name'=>'Retired service','approx_price'=>50,'is_active'=>false]);
 $this->postJson($url.'/services',['service_id'=>$inactiveService,'price'=>50])->assertUnprocessable();
 $this->assertDatabaseMissing('order_services',['order_id'=>$id,'service_id'=>$inactiveService]);
 $this->postJson($url.'/services',['custom_name'=>'Screen repair','price'=>50.75])->assertCreated();
 $part=\Illuminate\Support\Facades\DB::table('spare_parts')->insertGetId(['name'=>'Cable','quantity'=>2,'unit_price'=>12.25,'is_active'=>true]);
 $this->postJson($url.'/parts',['part_id'=>$part,'quantity'=>2])->assertCreated();
 $this->patchJson($url.'/status',['status'=>'ready'])->assertOk();
 $this->asActor($staff);
 $invoice=$this->postJson($url.'/invoice')->assertCreated()->assertJsonPath('data.total_amount','75.25')->assertJsonCount(2,'data.items')->json('data.id');
 $this->patchJson($url.'/status',['status'=>'delivered'])->assertConflict();
 $pdf=$this->get('/api/v1/invoices/'.$invoice.'/pdf');$pdf->assertOk()->assertHeader('Content-Type','application/pdf');$this->assertStringStartsWith('%PDF-',$pdf->getContent());
 $this->patchJson('/api/v1/invoices/'.$invoice.'/pay')->assertOk();
 $this->patchJson($url.'/status',['status'=>'delivered'])->assertOk();
 $this->assertDatabaseHas('repair_orders',['id'=>$id,'status'=>'Delivered']);
 $this->assertDatabaseHas('invoices',['id'=>$invoice,'status'=>'paid']);
 $this->asActor($customer);$this->getJson($url.'/history')->assertOk();$this->getJson('/api/v1/invoices/'.$invoice)->assertOk()->assertJsonPath('data.total_amount','75.25')->assertJsonCount(2,'data.items');
 $this->get('/api/v1/invoices/'.$invoice.'/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
 $this->getJson('/api/v1/users')->assertForbidden();
 config(['mail.default'=>'array','mail.mailers.array.transport'=>'array','mail.from.address'=>'shop@example.test']);
 $this->artisan('notifications:send')->assertExitCode(0);
 $this->assertDatabaseHas('email_notifications',['order_id'=>$id,'status'=>'sent']);
 $notification=\Illuminate\Support\Facades\DB::table('email_notifications')->where('order_id',$id)->first();
 \Illuminate\Support\Facades\DB::table('email_notifications')->where('id',$notification->id)->update(['status'=>'queued','attempts'=>0,'sent_at'=>null]);
 \Illuminate\Support\Facades\Mail::shouldReceive('raw')->times(3)->andThrow(new \RuntimeException('Simulated SMTP failure'));
 for($attempt=1;$attempt<=3;$attempt++){
 $this->artisan('notifications:send')->assertExitCode(0);
 $this->assertDatabaseHas('email_notifications',['id'=>$notification->id,'attempts'=>$attempt,'status'=>$attempt===3?'failed':'queued']);
 }
 }
}
