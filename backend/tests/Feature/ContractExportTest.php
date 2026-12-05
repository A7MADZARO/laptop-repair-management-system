<?php
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Models\User;
final class ContractExportTest extends TestCase {
 use RefreshDatabase;
 public function createApplication(){ $app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();return $app; }
 public function testVerificationToken():void {
 $u=User::create(['name'=>'Customer','email'=>'verify@example.test','phone'=>'0590000000','password_hash'=>Hash::make('test-password'),'role'=>'customer','is_active'=>true]);
 $url=URL::temporarySignedRoute('verify-email',now()->addHour(),['id'=>$u->id]);
 $this->postJson('/api/v1/auth/verify-email',['token'=>$url])->assertOk();
 $this->assertNotNull($u->fresh()->email_verified_at);
 }
 public function testReportPdf():void {
 $u=User::create(['name'=>'Manager','email'=>'manager@example.test','phone'=>'0590000000','password_hash'=>Hash::make('test-password'),'role'=>'manager','is_active'=>true,'email_verified_at'=>now()]);
 $this->withToken($u->createToken('test')->plainTextToken);
 $this->getJson('/api/v1/users')->assertOk();
 $response=$this->get('/api/v1/reports/stock?format=pdf');
 $response->assertOk()->assertHeader('Content-Type','application/pdf');
 $this->assertStringStartsWith('%PDF-', $response->getContent());
 $arabic=$this->withHeader('Accept-Language','ar')->get('/api/v1/reports/stock?format=pdf');$arabic->assertOk()->assertHeader('Content-Type','application/pdf');$this->assertStringStartsWith('%PDF-',$arabic->getContent());
 }
 public function testRegistrationMailTransport():void {
 config(['mail.default'=>'array','mail.mailers.array.transport'=>'array','mail.from.address'=>'shop@example.test','mail.from.name'=>'Repair shop']);
 $this->postJson('/api/v1/auth/register',['name'=>'New customer','email'=>'new@example.test','phone'=>'0590000000','password'=>'Laptop2026','password_confirmation'=>'Laptop2026'])->assertCreated();
 $this->assertDatabaseHas('users',['email'=>'new@example.test']);
 $this->assertCount(1,Mail::mailer('array')->getSymfonyTransport()->messages());
 }
}
