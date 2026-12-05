<?php
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
final class ApiTest extends TestCase {
 use RefreshDatabase;
 public function createApplication(){
 $app=require __DIR__.'/../../bootstrap/app.php';
 $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
 return $app;
 }
 private function token(string $role):string {
 $u=User::create(['name'=>'Test '.$role,'email'=>$role.'@example.test','phone'=>'0590000000','password_hash'=>Hash::make('test-password'),'role'=>$role,'is_active'=>true,'email_verified_at'=>now()]);
 return $u->createToken('test')->plainTextToken;
 }
 public function testAnonymousDenied():void {$this->getJson('/api/v1/orders')->assertUnauthorized();}
 public function testCustomerCannotCreatePart():void {$this->withToken($this->token('customer'))->postJson('/api/v1/parts',['name'=>'RAM','quantity'=>3,'unit_price'=>10])->assertForbidden();}
 public function testManagerCatalogLifecycle():void {
 $this->withToken($this->token('manager'));
 $id=$this->postJson('/api/v1/parts',['name'=>'RAM','quantity'=>3,'unit_price'=>10])->assertCreated()->json('data.id');
 $this->assertDatabaseHas('spare_parts',['id'=>$id,'quantity'=>3]);
 $this->putJson('/api/v1/parts/'.$id,['name'=>'RAM','quantity'=>5,'unit_price'=>12])->assertOk();
 $this->patchJson('/api/v1/parts/'.$id.'/status',['is_active'=>false])->assertOk();
 $this->assertDatabaseHas('spare_parts',['id'=>$id,'quantity'=>5,'is_active'=>false]);
 }
}