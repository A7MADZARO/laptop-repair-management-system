<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExportController;
use App\Http\Middleware\TokenActivity;
Route::prefix('v1')->middleware([TokenActivity::class, 'auth:sanctum'])->group(function () {
    Route::get('invoices/{id}/pdf', [ExportController::class, 'invoice'])->middleware('role:customer,staff,manager');

    Route::get('reports/{type}/pdf', [ExportController::class, 'report'])->middleware('role:manager');
});
