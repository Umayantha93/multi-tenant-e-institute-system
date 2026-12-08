<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassBatchController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\FeePaymentController;
use App\Http\Controllers\Api\InstituteSettingController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\Platform\CommissionController;
use App\Http\Controllers\Api\Platform\OverviewController;
use App\Http\Controllers\Api\Platform\SettingController;
use App\Http\Controllers\Api\Platform\TenantController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\TeacherPayoutController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store']);
Route::get('/portal/{token}', [PortalController::class, 'show']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'show']);
    Route::post('/logout', [AuthController::class, 'destroy']);

    Route::middleware('role:super_admin')->prefix('platform')->group(function (): void {
        Route::get('/overview', OverviewController::class);
        Route::get('/settings', [SettingController::class, 'show']);
        Route::put('/settings', [SettingController::class, 'update']);
        Route::get('/commissions', CommissionController::class);
        Route::post('/tenants/{tenant}/onboarding-payment', [TenantController::class, 'recordOnboarding']);
        Route::apiResource('tenants', TenantController::class);
    });

    Route::middleware(['role:owner,admin,cashier,teacher', 'tenant'])->group(function (): void {
        Route::get('/dashboard', DashboardController::class);
        Route::get('/reports', [ReportController::class, 'index']);
        Route::get('/reports/day-end', [ReportController::class, 'dayEnd']);

        Route::apiResource('students', StudentController::class);
        Route::apiResource('classes', ClassBatchController::class)->parameters(['classes' => 'classBatch']);
        Route::post('/classes/{classBatch}/enrollments', [EnrollmentController::class, 'store']);
        Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy']);

        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance', [AttendanceController::class, 'store']);

        Route::apiResource('payments', FeePaymentController::class)->only(['index', 'store', 'show']);

        Route::get('/teachers', [TeacherController::class, 'index']);
        Route::post('/teachers', [TeacherController::class, 'store']);
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);

        Route::get('/payouts', [TeacherPayoutController::class, 'index']);
        Route::post('/payouts/preview', [TeacherPayoutController::class, 'preview']);
        Route::post('/payouts', [TeacherPayoutController::class, 'store']);
        Route::post('/payouts/{payout}/pay', [TeacherPayoutController::class, 'pay']);

        Route::post('/messages/whatsapp', [MessageController::class, 'store']);

        Route::get('/settings', [InstituteSettingController::class, 'show']);
        Route::put('/settings', [InstituteSettingController::class, 'update']);

        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
    });
});
