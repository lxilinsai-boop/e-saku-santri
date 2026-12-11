<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ManualPaymentController as AdminManualPaymentController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Parent\NotificationController as ParentNotificationController;
use App\Http\Controllers\Parent\TopupController as ParentTopupController;
use App\Http\Controllers\Parent\TransactionController as ParentTransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('parent.dashboard');
    }
    return redirect()->route('login');
});

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // CRUD Students
    Route::resource('students', AdminStudentController::class);

    // Withdraw Money
    Route::get('/withdrawals/create', [AdminWithdrawalController::class, 'create'])->name('withdrawals.create');
    Route::post('/withdrawals', [AdminWithdrawalController::class, 'store'])->name('withdrawals.store');

    // Manual Payment Verification
    Route::get('/manual-payments', [AdminManualPaymentController::class, 'index'])->name('manual_payments.index');
    Route::post('/manual-payments/{ref}/approve', [AdminManualPaymentController::class, 'approve'])->name('manual_payments.approve');
    Route::post('/manual-payments/{ref}/reject', [AdminManualPaymentController::class, 'reject'])->name('manual_payments.reject');

    // Transactions History & Receipts
    Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{ref}/receipt', [AdminTransactionController::class, 'receipt'])->name('transactions.receipt');
});

// Parent Routes
Route::middleware(['auth', 'role:parent'])->prefix('parent')->name('parent.')->group(function () {
    Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');

    // Top up Uang Saku
    Route::get('/topup/create', [ParentTopupController::class, 'create'])->name('topup.create');
    Route::post('/topup', [ParentTopupController::class, 'store'])->name('topup.store');
    Route::get('/topup/{ref}', [ParentTopupController::class, 'show'])->name('topup.show');
    Route::post('/topup/{ref}/upload-proof', [ParentTopupController::class, 'uploadProof'])->name('topup.upload_proof');

    // Transactions History & Receipts
    Route::get('/transactions', [ParentTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{ref}/receipt', [ParentTransactionController::class, 'receipt'])->name('transactions.receipt');

    // In-App Notifications
    Route::get('/notifications', [ParentNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [ParentNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [ParentNotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
});
