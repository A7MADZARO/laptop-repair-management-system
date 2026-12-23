<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivationController as C;
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->group(function(){
 Route::post('employees/{id}/invite',[C::class,'invite'])->middleware([TokenActivity::class,'auth:sanctum','role:manager','throttle:5,1']);
 Route::get('employees/{id}/activate',[C::class,'form'])->name('employee.activate')->middleware('throttle:10,1');
 Route::post('employees/{id}/activate',[C::class,'activate'])->middleware('throttle:5,1');
 Route::get('customers/{id}/activate',[C::class,'form'])->name('customer.activate')->middleware('throttle:10,1');
 Route::post('customers/{id}/activate',[C::class,'activate'])->name('customer.activate.submit')->middleware('throttle:5,1');
});
