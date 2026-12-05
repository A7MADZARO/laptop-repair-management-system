<?php
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Route;
final class ApiRouteCoverageTest extends TestCase {
 public function createApplication(){ $app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();return $app; }
 public function testRequiredRoutesExist():void {
 $expected=['POST auth/register','POST auth/verify-email','POST auth/login','POST auth/logout','GET auth/me','GET users','POST users','PUT users/{id}','PATCH users/{id}/status','GET customers','POST customers','GET devices','POST orders','GET orders','GET orders/{id}','PATCH orders/{id}/confirm','PATCH orders/{id}/assign','PATCH orders/{id}/claim','PATCH orders/{id}/status','POST orders/{id}/cancel','GET orders/{id}/history','POST orders/{id}/notes','POST orders/{id}/parts','DELETE orders/{id}/parts/{item}','POST orders/{id}/services','PUT orders/{id}/services/{item}','DELETE orders/{id}/services/{item}','GET parts','POST parts','PUT parts/{id}','PATCH parts/{id}/status','GET services','POST services','PUT services/{id}','GET settings','PUT settings/{key}','POST orders/{id}/invoice','GET invoices/{id}','GET invoices/{id}/pdf','PATCH invoices/{id}/pay','GET reports/{type}'];
 foreach($expected as $entry){[$method,$path]=explode(' ',$entry,2);$found=false;foreach(Route::getRoutes() as $route){if($route->uri()==='api/v1/'.$path && in_array($method,$route->methods())){$found=true;break;}}$this->assertTrue($found,$entry);}
 foreach(['orders','revenue','stock'] as $type){$route=Route::getRoutes()->match(Illuminate\Http\Request::create('/api/v1/reports/'.$type,'GET'));$this->assertSame('api/v1/reports/{type}',$route->uri());}
 }
}
