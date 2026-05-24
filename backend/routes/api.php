<?php

use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeductionController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\MoneyReceivedController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth.token', 'tenant.context'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/money-received', [MoneyReceivedController::class, 'index']);
    Route::post('/money-received', [MoneyReceivedController::class, 'store'])->middleware('role:Super Admin,Department Admin,Accountant');
    Route::get('/money-received/{moneyReceived}', [MoneyReceivedController::class, 'show']);
    Route::put('/money-received/{moneyReceived}', [MoneyReceivedController::class, 'update'])->middleware('role:Super Admin,Department Admin,Accountant');

    Route::get('/deductions', [DeductionController::class, 'index']);
    Route::post('/deductions', [DeductionController::class, 'store'])->middleware('role:Super Admin,Department Admin,Accountant');
    Route::get('/deductions/{deduction}', [DeductionController::class, 'show']);
    Route::put('/deductions/{deduction}', [DeductionController::class, 'update'])->middleware('role:Super Admin,Department Admin,Accountant');

    Route::post('/transactions/{id}/approve', [ApprovalController::class, 'approve'])->middleware('role:Super Admin,Department Admin,Approver / HOD');
    Route::post('/transactions/{id}/reject', [ApprovalController::class, 'reject'])->middleware('role:Super Admin,Department Admin,Approver / HOD');
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);
    Route::get('/approvals', [ApprovalController::class, 'index']);

    Route::get('/ledger', [LedgerController::class, 'index']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/exports/money-received', [ExportController::class, 'moneyReceived']);
    Route::get('/exports/deductions', [ExportController::class, 'deductions']);
    Route::get('/exports/ledger', [ExportController::class, 'ledger']);
    Route::get('/exports/reports', [ExportController::class, 'reports']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('role:Super Admin,Department Admin');
    Route::get('/roles', [RoleController::class, 'index'])->middleware('role:Super Admin,Department Admin');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('role:Super Admin,Department Admin,Viewer / Auditor');
    Route::get('/users', [UserController::class, 'index'])->middleware('role:Super Admin,Department Admin');
    Route::post('/users', [UserController::class, 'store'])->middleware('role:Super Admin');
    Route::get('/settings', [SettingController::class, 'index'])->middleware('role:Super Admin,Department Admin');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('role:Super Admin');
});
