<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController as C;
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->middleware([TokenActivity::class, 'auth:sanctum'])->group(function () {
    Route::get('invoices/{id}', [C::class, 'show'])->middleware('role:customer,staff,manager');

    Route::middleware('role:staff,manager')->group(function () {
        Route::post('orders/{id}/invoice', [C::class, 'issue']);
        Route::patch('invoices/{id}/pay', [C::class, 'pay']);
        Route::get('settings', [C::class, 'settings']);
    });

    Route::middleware('role:manager')->group(function () {
        Route::put('settings/{key}', [C::class, 'updateSetting']);
        Route::get('reports/{type}', [C::class, 'report']);
    });
});
