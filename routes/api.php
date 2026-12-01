<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\QuoteController;
use App\Http\Controllers\Api\V1\RfqController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'storeToken'])->name('auth.token');

    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('/auth/token', [AuthController::class, 'revokeToken'])->name('auth.revoke');

        Route::get('/rfqs', [RfqController::class, 'index'])->name('rfqs.index');
        Route::get('/rfqs/{id}', [RfqController::class, 'show'])->name('rfqs.show');
        Route::put('/rfqs/{id}/quote', [QuoteController::class, 'upsert'])->name('rfqs.quote');

        Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');

        Route::post('/purchase-orders/{id}/invoices', [InvoiceController::class, 'store'])->name('purchase-orders.invoices.store');
        Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->name('invoices.show');
    });
});
