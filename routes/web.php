<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\DeliveryOrderController;
use Illuminate\Support\Facades\Route;
use App\Models\Supplier;

Route::get('/', function () {
    return redirect()->route('login');
});

// Vendor Dashboard
Route::get('/vendor/dashboard', function () {
    $supplier = Supplier::where('User_ID', auth()->user()->User_ID)->first();

    $totalDO = $supplier ? \App\Models\DeliveryOrder::where('Supplier_ID', $supplier->Supplier_ID)->count() : 0;

    $pendingDO = $supplier ? \App\Models\DeliveryOrder::where('Supplier_ID', $supplier->Supplier_ID)
        ->where('Status', 'submitted')->count() : 0;

    $totalInvoice = $supplier ? \App\Models\Invoice::whereHas('deliveryOrder', function($q) use ($supplier) {
        $q->where('Supplier_ID', $supplier->Supplier_ID);
    })->count() : 0;

    $doStatuses = $supplier ? \App\Models\DeliveryOrder::where('Supplier_ID', $supplier->Supplier_ID)
        ->selectRaw('Status, COUNT(*) as count')
        ->groupBy('Status')
        ->pluck('count', 'Status') : collect();

    return view('vendor.dashboard', compact(
        'supplier', 'totalDO', 'pendingDO', 'totalInvoice', 'doStatuses'
    ));
})->middleware(['auth'])->name('vendor.dashboard');



// Default dashboard redirect based on role
Route::get('/dashboard', function () {
    $user = auth()->user();

    if (!$user) {
        return redirect()->route('login');
    }

    $role = strtolower(trim($user->Role ?? ''));

    if ($role === 'admin') {
        return redirect()->route('officer.admin.dashboard');

    } elseif ($role === 'staff' && strtolower(trim($user->staff->Department ?? '')) === 'finance') {
        return redirect()->route('officer.finance.pending-invoices');

    } elseif ($role === 'staff') {
        return redirect()->route('officer.staff.my-reviews');

    } elseif ($role === 'vendor') {
        return redirect()->route('vendor.dashboard');


    } else {
        auth()->logout();

        return redirect()->route('login')
            ->with('error', 'Unauthorized role. Please contact the administrator.');
    }

})->middleware(['auth'])->name('dashboard');

// Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Invoice Routes
Route::middleware('auth')->group(function () {
    Route::post('/invoice/extract-data', [InvoiceController::class, 'extractData']);
    Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice.index');
    Route::get('/invoice/create/{doId}', [InvoiceController::class, 'create'])->name('invoice.create');
    Route::post('/invoice/store', [InvoiceController::class, 'store']);
    Route::post('/audit/log', [InvoiceController::class, 'clientAuditLog']);
    Route::get('/invoice/do-items/{doId}', [InvoiceController::class, 'getDoItems']);
});

// Delivery Order Routes
Route::get('/delivery/create', [DeliveryOrderController::class, 'create'])->name('delivery.create');
Route::post('/delivery/insert', [DeliveryOrderController::class, 'insert'])->name('delivery.insert');
Route::get('/delivery/list', [DeliveryOrderController::class, 'list'])->name('delivery.list');
Route::get('/delivery/{id}', [DeliveryOrderController::class, 'show'])->name('delivery.show');
Route::delete('/delivery/{id}/delete', [DeliveryOrderController::class, 'destroy'])->name('delivery.destroy');
Route::get('/delivery/file/{id}/{type}', [DeliveryOrderController::class, 'showFile'])->name('delivery.file');
Route::post('/delivery/check-po', [DeliveryOrderController::class, 'checkPoNumber'])->name('delivery.checkPo');

require __DIR__ . '/auth.php';

// ============================================
// MODULE 4: INTERNAL REVIEW & APPROVAL WORKFLOW
// ============================================

use App\Http\Controllers\Officer\AdminDashboardController;
use App\Http\Controllers\Officer\DeliveryOrderReviewController;
use App\Http\Controllers\Officer\InvoiceReviewController;
use App\Http\Controllers\Officer\AuditController;

Route::middleware(['auth', 'officer'])->prefix('officer')->name('officer.')->group(function () {

    // ==================== ADMIN ROUTES ====================
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/do/{doId}/assign', [AdminDashboardController::class, 'assign'])->name('assign');
    });

    // ==================== STAFF ROUTES ====================
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/my-reviews', [DeliveryOrderReviewController::class, 'myReviews'])->name('my-reviews');
        Route::get('/do/{doId}/review', [DeliveryOrderReviewController::class, 'review'])->name('review');
        Route::post('/do/{doId}/approve', [DeliveryOrderReviewController::class, 'approve'])->name('approve');
        Route::post('/do/{doId}/reject', [DeliveryOrderReviewController::class, 'reject'])->name('reject');
        Route::post('/do/{doId}/forward-finance', [DeliveryOrderReviewController::class, 'forwardToFinance'])->name('forward-finance');
    });

    // ==================== FINANCE ROUTES ====================
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/pending-invoices', [InvoiceReviewController::class, 'pendingInvoices'])->name('pending-invoices');
        Route::get('/invoice/{invoiceId}/review', [InvoiceReviewController::class, 'review'])->name('review');
        Route::post('/invoice/{invoiceId}/forward-finance', [InvoiceReviewController::class, 'forwardToFinance'])->name('forward-finance');
        Route::post('/invoice/{invoiceId}/process-payment', [InvoiceReviewController::class, 'processPayment'])->name('process-payment');
        Route::post('/invoice/{invoiceId}/mark-paid', [InvoiceReviewController::class, 'markAsPaid'])->name('mark-paid');
        Route::post('/invoice/{invoiceId}/reject', [InvoiceReviewController::class, 'reject'])->name('reject');
    });

    // ==================== AUDIT ROUTES ====================
    Route::prefix('audit')->name('audit.')->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/export-csv', [AuditController::class, 'exportCsv'])->name('export-csv');
        Route::get('/export-pdf', [AuditController::class, 'exportPdf'])->name('export-pdf');
    });

});
