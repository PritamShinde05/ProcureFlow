<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\FailedJobController;
use App\Http\Controllers\Admin\OrganizationSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorManagementController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\InvoiceResolutionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\VendorDirectoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth('web')->check()
    ? redirect()->route('dashboard')
    : (auth('vendor')->check() ? redirect()->route('vendor.dashboard') : redirect()->route('login')));

Route::middleware('guest.guard:web')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth:web')->name('logout');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');

// Signed private file downloads (accessible to authorized web or vendor guards)
Route::middleware('signed')->group(function () {
    Route::get('/files/kyc/{document}', [FileController::class, 'kycDocument'])->name('files.kyc');
    Route::get('/files/purchase-orders/{purchaseOrder}/pdf', [FileController::class, 'purchaseOrderPdf'])->name('files.po-pdf');
    Route::get('/files/invoices/{invoice}/pdf', [FileController::class, 'invoicePdf'])->name('files.invoice-pdf');
});

Route::middleware(['auth:web', 'active.user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Org Admin routes
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('departments', DepartmentController::class)->except(['show', 'destroy']);
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::post('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('settings', [OrganizationSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [OrganizationSettingsController::class, 'update'])->name('settings.update');

        Route::get('vendors', [VendorManagementController::class, 'index'])->name('vendors.index');
        Route::get('vendors/invite', [VendorManagementController::class, 'createInvite'])->name('vendors.invite');
        Route::post('vendors/invite', [VendorManagementController::class, 'storeInvite'])->name('vendors.invite.store');
        Route::get('vendors/{organizationVendor}', [VendorManagementController::class, 'show'])->name('vendors.show');
        Route::post('vendors/{organizationVendor}/kyc', [VendorManagementController::class, 'decideKyc'])->name('vendors.kyc.decide');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('failed-jobs', [FailedJobController::class, 'index'])->name('failed-jobs.index');
        Route::post('failed-jobs/{uuid}/retry', [FailedJobController::class, 'retry'])->name('failed-jobs.retry');
    });

    // Purchase Requisitions
    Route::resource('requisitions', RequisitionController::class)->except(['destroy']);
    Route::post('requisitions/{requisition}/submit', [RequisitionController::class, 'submit'])->name('requisitions.submit');
    Route::post('requisitions/{requisition}/cancel', [RequisitionController::class, 'cancel'])->name('requisitions.cancel');

    // Approvals & Budgets
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('approvals/budgets', [ApprovalController::class, 'budgets'])->name('approvals.budgets');
    Route::get('approvals/{requisition}', [ApprovalController::class, 'show'])->name('approvals.show');
    Route::post('approvals/{requisition}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{requisition}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    // Procurement & RFQs
    Route::get('procurement/approved-prs', [RfqController::class, 'approvedPrs'])->name('procurement.approved-prs');
    Route::get('procurement/vendors', [VendorDirectoryController::class, 'index'])->name('procurement.vendors');
    Route::get('requisitions/{requisition}/rfq/create', [RfqController::class, 'create'])->name('rfqs.create');
    Route::post('requisitions/{requisition}/rfq', [RfqController::class, 'store'])->name('rfqs.store');

    Route::get('rfqs', [RfqController::class, 'index'])->name('rfqs.index');
    Route::get('rfqs/{rfq}', [RfqController::class, 'show'])->name('rfqs.show');
    Route::get('rfqs/{rfq}/quotes', [RfqController::class, 'quotesIndex'])->name('rfqs.quotes.index');
    Route::post('rfqs/{rfq}/publish', [RfqController::class, 'publish'])->name('rfqs.publish');
    Route::post('rfqs/{rfq}/extend-deadline', [RfqController::class, 'extendDeadline'])->name('rfqs.extend-deadline');
    Route::post('rfqs/{rfq}/cancel', [RfqController::class, 'cancel'])->name('rfqs.cancel');
    Route::get('rfqs/{rfq}/compare', [RfqController::class, 'compare'])->name('rfqs.compare');
    Route::post('rfqs/{rfq}/award', [RfqController::class, 'award'])->name('rfqs.award');

    // Purchase Orders
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::post('purchase-orders/{purchaseOrder}/resend', [PurchaseOrderController::class, 'resendEmail'])->name('purchase-orders.resend');

    // Goods Receipt Notes
    Route::get('deliveries', [GoodsReceiptController::class, 'awaitingDelivery'])->name('grns.awaiting');
    Route::get('purchase-orders/{purchaseOrder}/grns/create', [GoodsReceiptController::class, 'create'])->name('grns.create');
    Route::post('purchase-orders/{purchaseOrder}/grns', [GoodsReceiptController::class, 'store'])->name('grns.store');
    Route::get('grns/{grn}', [GoodsReceiptController::class, 'show'])->name('grns.show');
    Route::post('grns/{grn}/adjustments', [GoodsReceiptController::class, 'storeAdjustment'])->name('grns.adjust');

    // Invoices & Discrepancy Resolution
    Route::get('invoices', [InvoiceResolutionController::class, 'index'])->name('invoices.index');
    Route::get('invoices/discrepancies', [InvoiceResolutionController::class, 'discrepancyQueue'])->name('invoices.discrepancies');
    Route::get('invoices/{invoice}', [InvoiceResolutionController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/resolve', [InvoiceResolutionController::class, 'resolve'])->name('invoices.resolve');
});
