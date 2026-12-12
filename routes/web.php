
<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InventoryAssistantController;
use App\Http\Controllers\PasswordResetOtpController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {

    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('password.request');

    Route::post('/forgot-password', [
        PasswordResetOtpController::class,
        'sendOtp',
    ])->middleware('throttle:3,1')->name('password.email');

    Route::get('/verify-otp', [
        PasswordResetOtpController::class,
        'showVerifyForm',
    ])->name('password.otp.form');

    Route::post('/verify-otp', [
        PasswordResetOtpController::class,
        'verifyOtp',
    ])->middleware('throttle:5,1')->name('password.otp.verify');

    Route::get('/reset-password', [
        PasswordResetOtpController::class,
        'showResetForm',
    ])->name('password.reset.form');

    Route::post('/reset-password', [
        PasswordResetOtpController::class,
        'resetPassword',
    ])->middleware('throttle:5,1')->name('password.update');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->middleware('throttle:10,1')
        ->name('login');
});
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {

    // Admin only
    Route::prefix('admin')
        ->middleware('role:admin')
        ->group(function () {

            // Product Management
            Route::resource('products', ProductController::class)
                ->only(['create', 'store', 'edit', 'update']);

            Route::patch('/products/{id}/toggle-status', [ProductController::class, 'toggleStatus'])
                ->name('products.toggle-status');

            // Category Management
            Route::resource('categories', CategoryController::class)
                ->only(['create', 'store', 'edit', 'update', 'destroy']);

            // Stock Adjustment Approval / Rejection
            Route::patch('/stock-adjustments/{stockAdjustment}/approve', [
                StockAdjustmentController::class,
                'approve',
            ])->name('stock-adjustments.approve');

            Route::patch('/stock-adjustments/{stockAdjustment}/reject', [
                StockAdjustmentController::class,
                'reject',
            ])->name('stock-adjustments.reject');

            // Activity Logs
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');

            // User Management - Admin only
            Route::resource('users', UserController::class)
                ->except(['show', 'destroy']);

            // Department Management - Admin only
            Route::resource('departments', DepartmentController::class)
                ->only(['index', 'store', 'update']);

            Route::patch('/departments/{department}/toggle-status', [
                DepartmentController::class,
                'toggleStatus',
            ])->name('departments.toggle-status');
        });

    // Dashboard - All authenticated users
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Product and Category viewing - All roles
    Route::middleware('role:admin,staff,viewer')->group(function () {

        Route::resource('products', ProductController::class)
            ->only(['index', 'show']);

        Route::resource('categories', CategoryController::class)
            ->only(['index', 'show']);

        Route::post('/assistant/chat', [InventoryAssistantController::class, 'chat'])
            ->middleware('throttle:10,1')
            ->name('assistant.chat');

        // Stock transaction history
        Route::get('/stock-transactions', [StockTransactionController::class, 'index'])
            ->name('stock-transactions.index');

        // Stock adjustment history
        Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])
            ->name('stock-adjustments.index');
    });

    // Inventory operations - Admin and Staff
    Route::middleware('role:admin,staff')->group(function () {

        // Generate and print stock transaction reports
        Route::get('/stock-transactions/report', [
            ReportController::class,
            'generate',
        ])->name('stock-transactions.report');

        Route::post('/stock-transactions/report/print', [
            ReportController::class,
            'print',
        ])->name('stock-transactions.report.print');

        // Stock In / Stock Out
        Route::post('/stock-transactions', [StockTransactionController::class, 'store'])
            ->name('stock-transactions.store');

        // Submit stock adjustment
        Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])
            ->name('stock-adjustments.store');
    });

    // Logout - All authenticated users
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});
