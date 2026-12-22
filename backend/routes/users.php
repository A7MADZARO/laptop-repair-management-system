<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController as C;
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->middleware([TokenActivity::class, 'auth:sanctum'])->group(function () {
    Route::middleware('role:staff,manager')->group(function () {
        Route::get('technicians', [C::class, 'technicians']);
        Route::get('customers', [C::class, 'customers']);
        Route::post('customers', [C::class, 'createCustomer']);
    });

    Route::middleware('role:manager')->group(function () {
        Route::get('users', [C::class, 'employees']);
        Route::post('users', [C::class, 'createEmployee']);
        Route::put('users/{id}', [C::class, 'editEmployee']);
        Route::patch('users/{id}/status', [C::class, 'status']);
        Route::get('employees', [C::class, 'employees']);
        Route::post('employees', [C::class, 'createEmployee']);
        Route::put('employees/{id}', [C::class, 'editEmployee']);
        Route::patch('employees/{id}/status', [C::class, 'status']);
    });
});
