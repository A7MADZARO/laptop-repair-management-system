<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ItemController as C;
use App\Http\Middleware\TokenActivity;

Route::prefix('v1')->middleware([TokenActivity::class, 'auth:sanctum'])->group(function () {
    Route::get('services', [C::class, 'services']);

    Route::get('parts', [C::class, 'parts'])->middleware('role:technician,staff,manager');
    Route::put('orders/{id}/services/{item}', [C::class, 'editService'])
        ->middleware('role:technician,staff,manager');

    Route::middleware('role:manager')->group(function () {
        Route::post('parts', [C::class, 'savePart']);
        Route::put('parts/{id}', [C::class, 'savePart']);
        Route::patch('parts/{id}/status', [C::class, 'partStatus']);
        Route::post('services', [C::class, 'saveService']);
        Route::put('services/{id}', [C::class, 'saveService']);
    });

    Route::middleware('role:technician')->group(function () {
        Route::post('orders/{id}/notes', [C::class, 'note']);
        Route::post('orders/{id}/parts', [C::class, 'addPart']);
        Route::delete('orders/{id}/parts/{item}', [C::class, 'removePart']);
        Route::post('orders/{id}/services', [C::class, 'addService']);
        Route::delete('orders/{id}/services/{item}', [C::class, 'removeService']);
    });
});
