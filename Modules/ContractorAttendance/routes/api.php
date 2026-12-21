<?php
use Illuminate\Support\Facades\Route;
use Modules\ContractorAttendance\App\Http\Controllers\ContractorAttendanceController;
Route::middleware(['auth:sanctum','user.can_login','permission:contractor_attendance.view'])->prefix('v1/contractor-attendance')->group(function(){
 Route::get('contractors',[ContractorAttendanceController::class,'contractors']);
 Route::post('contractors',[ContractorAttendanceController::class,'storeContractor'])->middleware('permission:contractor_attendance.manage');
 Route::put('contractors/{id}',[ContractorAttendanceController::class,'updateContractor'])->middleware('permission:contractor_attendance.manage');
 Route::delete('contractors/{id}',[ContractorAttendanceController::class,'destroyContractor'])->middleware('permission:contractor_attendance.delete');
 Route::get('records',[ContractorAttendanceController::class,'attendance']);
 Route::get('export',[ContractorAttendanceController::class,'export'])->middleware('permission:contractor_attendance.export');
});
