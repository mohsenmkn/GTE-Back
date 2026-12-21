<?php

// Modules/Attendance/routes/api.php

use Illuminate\Support\Facades\Route;
use Modules\Attendance\App\Http\Controllers\AttendanceController;
use Modules\Attendance\App\Http\Controllers\AttendanceManagementController;

Route::middleware(['auth:sanctum', 'user.can_login'])->prefix('v1')->name('api.')->group(function () {
    // خلاصه تردد کاربر فعلی
    Route::get('attendance/summary', [AttendanceController::class, 'summary']);
    Route::get('attendance/latest', [AttendanceController::class, 'latest']);
    Route::get('attendance/me/daily', [AttendanceController::class, 'myDailyAttendance']);

    // مدیران HR
    Route::middleware(['permission:AdminHr.view'])->group(function () {
        Route::get('attendance/employees', [AttendanceController::class, 'employees']);
        Route::get('attendance/employees/{personnelCode}/summary', [AttendanceController::class, 'summaryForEmployee']);
        Route::get('attendance/employees/{personnelCode}/daily', [AttendanceController::class, 'dailyAttendance']);
        Route::get('attendance/employees/{personnelCode}/months', [AttendanceController::class, 'availableMonths']);  // 🔑 جدید

    });

    Route::middleware(['permission:attendance_management.view'])->group(function () {
        Route::get('attendance-management/{personnelCode}', [AttendanceManagementController::class, 'index']);
    });
    Route::middleware(['permission:attendance_management.create'])->post(
        'attendance-management/{personnelCode}',
        [AttendanceManagementController::class, 'store']
    );
    Route::middleware(['permission:attendance_management.update'])->put(
        'attendance-management/{personnelCode}',
        [AttendanceManagementController::class, 'update']
    );
    Route::middleware(['permission:attendance_management.delete'])->delete(
        'attendance-management/{personnelCode}',
        [AttendanceManagementController::class, 'destroy']
    );

});
