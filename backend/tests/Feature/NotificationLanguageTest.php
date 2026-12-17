<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;

final class NotificationLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function login(string $role): User
    {
        $user = User::create(['name' => ucfirst($role), 'email' => $role.'@example.test',
            'role' => $role, 'is_active' => true, 'email_verified_at' => now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
        return $user;
    }

    public function test_queued_changes_preserve_each_status_and_use_saved_language(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array',
            'mail.from.address' => 'shop@example.test']);
        $customer = $this->login('customer');
        $me = '/api/v1/auth/me';
        $this->patchJson($me,['preferred_language'=>'fr'])->assertUnprocessable();
        $this->patchJson($me,['preferred_language'=>'ar','role'=>'manager'])->assertOk()
            ->assertJsonPath('data.preferred_language','ar')->assertJsonPath('data.role','customer');
        $this->assertDatabaseHas('users',['id'=>$customer->id,'preferred_language'=>'ar']);
        $path = '/api/v1/orders';
        $fields = ['device'=>['brand'=>'Dell','model'=>'Latitude','serial_number'=>'SN-107'],
            'fault_description'=>'No power'];
        $order = $this->postJson($path,$fields)->assertCreated()->json('data');
        $this->postJson($path.'/'.$order['id'].'/cancel',['reason'=>'Later'])->assertOk();
        $this->artisan('notifications:send')->assertExitCode(0);
        $transport = Mail::mailer()->getSymfonyTransport();
        $messages = $transport->messages();
        $this->assertCount(2,$messages);
        foreach (['تم الحجز','ملغي'] as $i=>$label) {
            $message = $messages[$i]->getOriginalMessage();
            $this->assertSame($customer->email,$message->getTo()[0]->getAddress());
            $this->assertStringContainsString($order['order_number'],$message->getTextBody());
            $this->assertStringContainsString($label,$message->getTextBody());
        }
        $this->patchJson($me,['preferred_language'=>'en'])->assertOk();
        $fields['device']['serial_number'] = 'SN-108';
        $new = $this->postJson($path,$fields)->assertCreated()->json('data.order_number');
        $this->artisan('notifications:send')->assertExitCode(0);
        $this->artisan('notifications:send')->assertExitCode(0);
        $this->assertCount(3,$transport->messages());
        $this->assertStringContainsString($new.' is now Booked',$transport->messages()->last()->getOriginalMessage()->getTextBody());
        $this->login('staff');
        $this->patchJson($me,['preferred_language'=>'ar'])->assertForbidden();
    }
}
