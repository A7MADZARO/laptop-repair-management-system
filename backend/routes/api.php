<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->group(function(){
 Route::get('/health',fn()=>response()->json(['status'=>'ok']));
 Route::post('/auth/register',[AuthController::class,'register'])->middleware('throttle:5,1');
 Route::get('/auth/verify-email',[AuthController::class,'verify'])->name('verify-email');
 Route::post('/auth/login',[AuthController::class,'login'])->middleware('throttle:5,1');
 Route::middleware([TokenActivity::class,'auth:sanctum'])->group(function(){
 Route::get('/auth/me',[AuthController::class,'me']);
 Route::post('/auth/logout',[AuthController::class,'logout']);
 });
});
