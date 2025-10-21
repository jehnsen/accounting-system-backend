<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\ChartOfAccountController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\VendorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Business management
    Route::apiResource('businesses', BusinessController::class);
    Route::post('/businesses/{business}/select', [BusinessController::class, 'select']);

    // Routes that require an active business (multi-tenancy)
    Route::middleware('business.member')->group(function () {
        // Contacts
        Route::apiResource('customers', CustomerController::class);
        Route::apiResource('vendors', VendorController::class);

        // Chart of Accounts
        Route::apiResource('chart-of-accounts', ChartOfAccountController::class);

        // Sales
        Route::apiResource('invoices', InvoiceController::class);

        // Expenses
        Route::apiResource('bills', BillController::class);

        // File Uploads (The AI Hook)
        Route::prefix('uploads')->group(function () {
            Route::post('/bill', [UploadController::class, 'uploadBill']);
            Route::get('/', [UploadController::class, 'index']);
            Route::get('/{upload}', [UploadController::class, 'show']);
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/profit-and-loss', [ReportController::class, 'profitAndLoss']);
            Route::get('/balance-sheet', [ReportController::class, 'balanceSheet']);
        });
    });
});
