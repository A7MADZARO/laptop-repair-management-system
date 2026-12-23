<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController,OrderController};
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->group(function(){
 Route::get('/health',fn()=>response()->json(['status'=>'ok']));
 Route::post('/auth/register',[AuthController::class,'register'])->middleware('throttle:5,1');
 Route::get('/auth/verify-email',[AuthController::class,'verify'])->name('verify-email');
 Route::post('/auth/verify-email',[AuthController::class,'verifyToken'])->middleware('throttle:5,1');
 Route::post('/auth/resend-verification',[AuthController::class,'resend'])->middleware('throttle:5,1,resend-verification');
 Route::post('/auth/login',[AuthController::class,'login'])->middleware('throttle:5,1');
 Route::middleware([TokenActivity::class,'auth:sanctum'])->group(function(){
 Route::patch('/auth/me',[AuthController::class,'language'])->middleware('role:customer');
 Route::get('/auth/me',[AuthController::class,'me']);
 Route::post('/auth/logout',[AuthController::class,'logout']);
 Route::get('/devices',[OrderController::class,'devices'])->middleware('role:customer,staff,manager');
 Route::get('/orders',[OrderController::class,'index']);
 Route::post('/orders',[OrderController::class,'store'])->middleware('role:customer,staff,manager');
 Route::get('/orders/{id}',[OrderController::class,'show']);
 Route::patch('/orders/{id}/confirm',[OrderController::class,'confirm'])->middleware('role:staff,manager');
 Route::patch('/orders/{id}/assign',[OrderController::class,'assign'])->middleware('role:staff,manager');
 Route::patch('/orders/{id}/claim',[OrderController::class,'claim'])->middleware('role:technician');
 Route::patch('/orders/{id}/status',[OrderController::class,'status']);
 Route::post('/orders/{id}/cancel',[OrderController::class,'cancel']);
 Route::get('/orders/{id}/history',[OrderController::class,'history']);
 });
});
require __DIR__.'/items.php';
require __DIR__.'/billing.php';
require __DIR__.'/users.php';

Route::get('v1/ready', function () {
    Illuminate\Support\Facades\DB::table('users')->exists();
    return ['status' => 'ready', 'revision' => is_file(base_path('revision.txt')) ? trim(file_get_contents(base_path('revision.txt'))) : 'local'];
});
