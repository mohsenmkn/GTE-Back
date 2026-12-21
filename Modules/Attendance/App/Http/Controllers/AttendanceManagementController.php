<?php

namespace Modules\Attendance\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceManagementController extends Controller
{
    public function store(Request $request, string $personnelCode): JsonResponse
    {
        $request->user()->can('attendance_management.create') || abort(403);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'regex:/^\d{2}:\d{2}:\d{2}$/'],
            'reader_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'unique_code' => ['required', 'string', 'max:100'],
        ]);

        DB::connection('kasraunis')->table('UNIS.dbo.tEnter')->insert([
            'C_Date' => str_replace('-', '', $data['date']),
            'C_Time' => str_replace(':', '', $data['time']),
            'L_TID' => (int) $data['reader_id'],
            'L_UID' => $personnelCode,
            'C_Name' => $data['name'],
            'C_Unique' => $data['unique_code'],
            'C_Office' => '****',
            'C_Post' => '****',
            'C_Card' => '',
            'L_UserType' => 0,
            'L_Mode' => 3,
            'L_MatchingType' => 0,
            'L_Result' => 0,
            'L_IsPicture' => 1,
            'L_Device' => 0,
            'C_Property' => 1000,
            'L_OverCount' => 0,
            'L_JobCode' => 0,
            'L_Etc' => 16,
            'L_Trans' => 0,
            'L_NvrChannel1' => null,
            'L_NvrChannel2' => null,
            'L_NvrChannel3' => null,
            'L_NvrChannel4' => null,
            'D_Latitude' => 0,
            'D_Longitude' => 0,
            'C_MobilePhone' => null,
        ]);

        return response()->json(['message' => 'تردد در جدول tEnter ثبت شد.'], 201);
    }

    public function index(Request $request, string $personnelCode): JsonResponse
    {
        $request->user()->can('attendance_management.view') || abort(403);

        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $query = DB::connection('kasraunis')->table('UNIS.dbo.tEnter')->where('L_UID', $personnelCode);

        if ($request->filled('date')) {
            $query->where('C_Date', str_replace('-', '', $request->query('date')));
        }

        $records = $query->orderByDesc('C_Date')->orderByDesc('C_Time')->limit(500)->get([
            'C_Date', 'C_Time', 'L_TID', 'L_UID', 'C_Name', 'C_Unique', 'C_Card', 'L_Mode', 'L_Result',
        ]);

        return response()->json(['data' => $records]);
    }

    public function update(Request $request, string $personnelCode): JsonResponse
    {
        $request->user()->can('attendance_management.update') || abort(403);

        $data = $request->validate([
            'original_date' => ['required', 'regex:/^\d{8}$/'],
            'original_time' => ['required', 'regex:/^\d{6}$/'],
            'original_reader_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'regex:/^\d{2}:\d{2}:\d{2}$/'],
            'reader_id' => ['required', 'integer'],
        ]);

        $oldDate = $data['original_date'];
        $oldTime = $data['original_time'];
        $oldReader = (int) $data['original_reader_id'];
        $oldPooledRecord = "{$oldDate} {$oldTime} {$personnelCode} {$oldReader}";
        $newDate = str_replace('-', '', $data['date']);
        $newTime = str_replace(':', '', $data['time']);

        $connection = DB::connection('kasraunis');
        $result = $connection->transaction(function () use (
            $connection, $oldDate, $oldTime, $personnelCode, $oldReader, $oldPooledRecord, $newDate, $newTime, $data
        ): array {
            $updated = $connection->table('UNIS.dbo.tEnter')
                ->where('C_Date', $oldDate)->where('C_Time', $oldTime)
                ->where('L_UID', $personnelCode)->where('L_TID', $oldReader)
                ->update(['C_Date' => $newDate, 'C_Time' => $newTime, 'L_TID' => (int) $data['reader_id']]);

            if (!$updated) {
                return ['updated' => false, 'deleted' => 0];
            }

            $deleted = $connection->table('framework.Att.Attendance')
                ->where('CardKhanNo', $oldReader)
                ->where('pooledrecord', $oldPooledRecord)
                ->delete();

            return ['updated' => true, 'deleted' => $deleted];
        });

        if (!$result['updated']) {
            return response()->json(['message' => 'رکورد تردد پیدا نشد یا تغییری در آن ایجاد نشد.'], 404);
        }

        return response()->json([
            'message' => $result['deleted'] > 0
                ? 'تردد ویرایش شد و رکورد متناظر سامانه تردد حذف شد.'
                : 'تردد ویرایش شد؛ رکورد متناظری در جدول Attendance پیدا نشد.',
            'deleted_attendance' => $result['deleted'],
        ]);
    }

    public function destroy(Request $request, string $personnelCode): JsonResponse
    {
        $request->user()->can('attendance_management.delete') || abort(403);

        $data = $request->validate([
            'date' => ['required', 'regex:/^\d{8}$/'],
            'time' => ['required', 'regex:/^\d{6}$/'],
            'reader_id' => ['required', 'integer'],
        ]);

        $date = $data['date'];
        $time = $data['time'];
        $readerId = (int) $data['reader_id'];
        $pooledRecord = "{$date} {$time} {$personnelCode} {$readerId}";
        $connection = DB::connection('kasraunis');

        $result = $connection->transaction(function () use (
            $connection, $date, $time, $personnelCode, $readerId, $pooledRecord
        ): array {
            $deletedEnter = $connection->table('UNIS.dbo.tEnter')
                ->where('C_Date', $date)->where('C_Time', $time)
                ->where('L_UID', $personnelCode)->where('L_TID', $readerId)
                ->delete();

            if (!$deletedEnter) {
                return ['enter' => 0, 'attendance' => 0];
            }

            $deletedAttendance = $connection->table('framework.Att.Attendance')
                ->where('CardKhanNo', $readerId)
                ->where('pooledrecord', $pooledRecord)
                ->delete();

            return ['enter' => $deletedEnter, 'attendance' => $deletedAttendance];
        });

        if (!$result['enter']) {
            return response()->json(['message' => 'رکورد تردد پیدا نشد.'], 404);
        }

        return response()->json([
            'message' => $result['attendance'] > 0
                ? 'رکورد تردد از هر دو جدول حذف شد.'
                : 'رکورد tEnter حذف شد؛ رکورد متناظری در Attendance پیدا نشد.',
            'deleted_tenter' => $result['enter'],
            'deleted_attendance' => $result['attendance'],
        ]);
    }
}
