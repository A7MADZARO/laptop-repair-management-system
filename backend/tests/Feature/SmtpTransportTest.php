<?php
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
final class SmtpTransportTest extends TestCase {
 public function createApplication(){ $app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();return $app; }
 public function testSmtpDelivery():void {
 if(getenv('TEST_SMTP')!=='1')$this->markTestSkipped('Mailpit service required');
 config(['mail.default'=>'smtp','mail.mailers.smtp'=>['transport'=>'smtp','host'=>'127.0.0.1','port'=>1025,'timeout'=>10],'mail.from.address'=>'shop@example.test','mail.from.name'=>'Repair Shop']);
 $subject='Repair SMTP '.bin2hex(random_bytes(8));
 Mail::raw('Repair notification transport test',fn($m)=>$m->to('customer@example.test')->subject($subject));
 $messages=Http::get('http://127.0.0.1:8025/api/v1/messages')->throw()->json('messages');
 $this->assertContains($subject,array_column($messages,'Subject'));
 }
}
