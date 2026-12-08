<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Auth routes (handled by Breeze)
require __DIR__ . '/auth.php';

// Protected routes
Route::middleware(['auth', \App\Http\Middleware\PreventBackHistory::class])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Settings (Admin only)
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index')->middleware('role:admin');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update')->middleware('role:admin');
    Route::post('/settings/logo/delete', [SettingController::class, 'deleteLogo'])->name('settings.delete-logo')->middleware('role:admin');
    Route::get('/settings/whatsapp', [SettingController::class, 'whatsapp'])->name('settings.whatsapp.index')->middleware('role:admin');
    Route::put('/settings/whatsapp', [SettingController::class, 'updateWhatsapp'])->name('settings.whatsapp.update')->middleware('role:admin');

    // Santri Management (All roles can view, Admin/Pengurus can manage)
    Route::get('santri/template', [SantriController::class, 'downloadTemplate'])->name('santri.template');
    Route::post('santri/import', [SantriController::class, 'import'])->name('santri.import');
    Route::get('api/santri/search', [SantriController::class, 'search'])->name('santri.search');
    Route::resource('santri', SantriController::class)->except(['destroy']);
    Route::delete('santri/{santri}', [SantriController::class, 'destroy'])
        ->middleware('role:admin,pengurus')
        ->name('santri.destroy');

    // Product Management (Admin/Pengurus can manage)
    Route::get('products/pdf', [ProductController::class, 'exportPdf'])->name('products.pdf')->middleware('role:admin,pengurus');
    Route::get('products/template', [ProductController::class, 'downloadTemplate'])->name('products.template');
    Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
    Route::get('api/products/search', [ProductController::class, 'search'])->name('products.search');
    Route::resource('products', ProductController::class)->middleware('role:admin,pengurus');

    // Transactions (Kasir can access all, others can view)
    Route::prefix('transactions')->name('transactions.')->group(function () {
        // Deposit
        Route::get('deposit', [TransactionController::class, 'depositForm'])
            ->middleware('role:kasir,admin')
            ->name('deposit.form');
        Route::post('deposit', [TransactionController::class, 'processDeposit'])
            ->middleware('role:kasir,admin')
            ->name('deposit.process');

        // Purchase (POS)
        Route::get('purchase', [TransactionController::class, 'purchaseForm'])
            ->middleware('role:kasir,admin')
            ->name('purchase.form');
        Route::post('purchase', [TransactionController::class, 'processPurchase'])
            ->middleware('role:kasir,admin')
            ->name('purchase.process');

        // Debt Payment
        Route::get('payment', [TransactionController::class, 'paymentForm'])
            ->middleware('role:kasir,admin')
            ->name('payment.form');
        Route::post('payment', [TransactionController::class, 'processPayment'])
            ->middleware('role:kasir,admin')
            ->name('payment.process');

        // Withdrawal
        Route::get('withdrawal', [TransactionController::class, 'withdrawalForm'])
            ->middleware('role:kasir,admin')
            ->name('withdrawal.form');
        Route::post('withdrawal', [TransactionController::class, 'processWithdrawal'])
            ->middleware('role:kasir,admin')
            ->name('withdrawal.process');

        // Receipt
        Route::get('receipt/{id}', [TransactionController::class, 'receipt'])->name('receipt');

        // History & Delete
        Route::get('history', [TransactionController::class, 'history'])
            ->middleware('role:admin,pengurus')
            ->name('history');
        Route::delete('{id}', [TransactionController::class, 'destroy'])
            ->middleware('role:admin,pengurus')
            ->name('destroy');

        // AJAX
        Route::get('api/santri/{id}', [TransactionController::class, 'getSantriInfo'])->name('santri.info');
    });

    // Approval System (Pengurus and Admin only)
    Route::prefix('approval')->name('approval.')->middleware('role:pengurus,admin')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');

        // Approve
        Route::get('{santri}/approve', [ApprovalController::class, 'showApproveForm'])->name('approve.form');
        Route::post('{santri}/approve', [ApprovalController::class, 'approve'])->name('approve');

        // Block
        Route::get('{santri}/block', [ApprovalController::class, 'showBlockForm'])->name('block.form');
        Route::post('{santri}/block', [ApprovalController::class, 'block'])->name('block');

        // Change Limit
        Route::get('{santri}/change-limit', [ApprovalController::class, 'showChangeLimitForm'])->name('change-limit.form');
        Route::post('{santri}/change-limit', [ApprovalController::class, 'changeLimit'])->name('change-limit');

        // History
        Route::get('{santri}/history', [ApprovalController::class, 'history'])->name('history');
    });

    // Reports (Pengurus and Admin can access all, Kasir limited)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('daily', [ReportController::class, 'daily'])->name('daily');
        Route::get('daily/pdf', [ReportController::class, 'dailyPdf'])->name('daily.pdf');
        Route::get('monthly', [ReportController::class, 'monthly'])->name('monthly');
        Route::get('monthly/pdf', [ReportController::class, 'monthlyPdf'])->name('monthly.pdf');
        Route::get('per-santri', [ReportController::class, 'perSantri'])->name('per-santri');
        Route::get('per-santri/pdf', [ReportController::class, 'perSantriPdf'])->name('per-santri.pdf');
        Route::get('search-santri', [ReportController::class, 'searchSantri'])->name('search-santri');
        Route::get('saldo', [ReportController::class, 'saldo'])->name('saldo');
        Route::get('saldo/pdf', [ReportController::class, 'saldoPdf'])->name('saldo.pdf');

        Route::middleware('role:pengurus,admin')->group(function () {
            Route::get('debt', [ReportController::class, 'debt'])->name('debt');
            Route::get('debt/pdf', [ReportController::class, 'debtPdf'])->name('debt.pdf');
            Route::get('top-products', [ReportController::class, 'topProducts'])->name('top-products');
            Route::get('top-products/pdf', [ReportController::class, 'topProductsPdf'])->name('top-products.pdf');
            Route::get('financial', [ReportController::class, 'financial'])->name('financial');
        });
    });

    // WhatsApp Notifications
    Route::middleware('role:pengurus,admin')->prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::post('/debt/{santri}/send', [\App\Http\Controllers\WhatsAppController::class, 'sendDebt'])->name('send_debt');
    });
});


require __DIR__ . '/auth.php';
