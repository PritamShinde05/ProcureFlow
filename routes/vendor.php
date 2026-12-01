<?php

use App\Http\Controllers\Vendor\AuthController;
use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\InvoiceController;
use App\Http\Controllers\Vendor\NotificationController;
use App\Http\Controllers\Vendor\ProfileKycController;
use App\Http\Controllers\Vendor\PurchaseOrderController;
use App\Http\Controllers\Vendor\RfqController;
use App\Http\Controllers\Vendor\TokenController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest.guard:vendor')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:vendor')->name('logout');

Route::middleware(['auth:vendor', 'active.vendor'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileKycController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileKycController::class, 'updateProfile'])->name('profile.update');
    Route::post('/kyc/{organizationVendor}/upload', [ProfileKycController::class, 'uploadKyc'])->name('kyc.upload');

    Route::get('/rfqs', [RfqController::class, 'index'])->name('rfqs.index');
    Route::get('/rfqs/{rfq}', [RfqController::class, 'show'])->name('rfqs.show');
    Route::put('/rfqs/{rfq}/quote', [RfqController::class, 'submitQuote'])->name('rfqs.quote');

    Route::get('/quotes', [RfqController::class, 'myQuotes'])->name('quotes.index');

    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/purchase-orders/{purchaseOrder}/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

    Route::get('/tokens', [TokenController::class, 'index'])->name('tokens.index');
    Route::post('/tokens', [TokenController::class, 'store'])->name('tokens.store');
    Route::delete('/tokens/{tokenId}', [TokenController::class, 'destroy'])->name('tokens.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});
