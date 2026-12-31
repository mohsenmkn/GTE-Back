<?php

namespace Modules\HR\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\HR\App\Models\EmployeeArchiveDocument;
use Modules\HR\App\Models\EmployeeArchiveProfile;
use Modules\HR\App\Models\EmployeeArchiveInsuranceRecord;
use Modules\HR\App\Models\EmployeePosition;
use Modules\HR\App\Models\EmployeeRelative;
use Modules\HR\App\Services\EmployeeService;
use Modules\HR\App\Models\EmployeeTraining;

class EmployeeArchiveController extends Controller
{
    private const DOCUMENT_TYPES = [
        'birth_certificate', 'national_card', 'military_service', 'personnel_photo',
        'marriage_certificate', 'divorce_certificate', 'dependent_birth_certificate',
        'dependent_death_certificate', 'education_degree', 'degree_authenticity',
        'training_inhouse_certificate', 'training_external_certificate',
        'medical_pre_employment', 'medical_periodic', 'medical_job_change',
        'medical_sick_leave', 'medical_psychological', 'employment_contract', 'criminal_record_clearance',
        'addiction_clearance', 'other',
        'misc_promotion_letter', 'misc_demotion_letter', 'misc_disciplinary_committee_letter',
        'misc_salary_deduction_letter', 'misc_sports_mission_letter', 'misc_mission_work_report', 'misc_other',
    ];

    public function employees(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('search', ''));
        $employees = EmployeePosition::query()
            ->with(['user:id,name,national_code,personnel_code,mobile', 'unit:id,title'])
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('personnel_code', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u
                            ->where('national_code', 'like', "%{$term}%")
                            ->orWhere('personnel_code', 'like', "%{$term}%")
                            ->orWhere('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('personnel_code')
            ->limit(30)
            ->get()
            ->map(fn ($position) => [
                'id' => $position->user_id,
                'name' => $position->user?->name,
                'national_code' => $position->user?->national_code,
                'personnel_code' => $position->personnel_code,
                'mobile' => $position->user?->mobile,
                'unit' => $position->unit?->title,
            ]);

        return response()->json(['employees' => $employees]);
    }

    public function show(int $user): JsonResponse
    {
        $position = EmployeePosition::with('user', 'unit')->where('user_id', $user)->firstOrFail();
        $employee = $position->user;
        $profile = EmployeeArchiveProfile::firstOrNew(['user_id' => $employee->id]);
        $employment = app(EmployeeService::class)->getEmploymentInfo($position->gt_employee_id, (string) $position->personnel_code);
        $identity = $this->archiveIdentityData($employment);
        $relatives = EmployeeRelative::where('user_id', $employee->id)->ordered()->get();
        $documents = EmployeeArchiveDocument::where('user_id', $employee->id)->latest()->get()
            ->map(fn ($doc) => $this->documentPayload($doc));

        $requiredTypes = ['birth_certificate', 'national_card', 'military_service', 'personnel_photo'];
        $present = $documents->whereNull('relative_id')->pluck('document_type')->unique()->all();
        $expectedContractYears = $this->expectedContractYears($employment['employment_date'] ?? null);
        $uploadedContractYears = $documents->where('document_type', 'employment_contract')
            ->pluck('contract_year')->filter()->unique()->map(fn ($year) => (int) $year)->values();
        $missingContractYears = array_values(array_diff($expectedContractYears, $uploadedContractYears->all()));

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'national_code' => $employee->national_code,
                'personnel_code' => $employee->personnel_code,
                'mobile' => $employee->mobile,
                'unit' => $employee->employeePosition?->unit?->title,
            ],
            'profile' => array_merge($profile->toArray(), array_filter($identity, fn ($value) => $value !== null && $value !== '')),
            'relatives' => $relatives,
            'documents' => $documents,
            'contracts' => [
                'expected_years' => $expectedContractYears,
                'uploaded_years' => $uploadedContractYears,
                'missing_years' => $missingContractYears,
                'missing_count' => count($missingContractYears),
            ],
            'insurance_system' => app(EmployeeService::class)->getEmployeeInsuranceInfo($position->gt_employee_id),
            'insurance_records' => EmployeeArchiveInsuranceRecord::where('user_id', $employee->id)
                ->latest('inquiry_date')->get(),
            'trainings' => EmployeeTraining::where('user_id', $employee->id)
                ->orderByDesc('synced_at')
                ->get(['id', 'course_title', 'course_code', 'performance_hours', 'start_year', 'start_month', 'end_year', 'end_month']),
            'completion' => [
                'required' => count($requiredTypes),
                'completed' => count(array_intersect($requiredTypes, $present)),
                'missing' => array_values(array_diff($requiredTypes, $present)),
            ],
        ]);
    }

    public function storeInsuranceRecord(Request $request, int $user): JsonResponse
    {
        EmployeePosition::where('user_id', $user)->firstOrFail();
        $data = $request->validate([
            'source' => 'required|in:system,manual',
            'inquiry_date' => 'required|date',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:2000',
        ]);
        $asOf = Carbon::parse($data['end_date'] ?? $data['inquiry_date'])->startOfDay();
        $start = Carbon::parse($data['start_date'])->startOfDay();
        abort_if($asOf->lt($start), 422, 'تاریخ پایان یا استعلام نمی‌تواند قبل از شروع سابقه باشد.');
        $record = EmployeeArchiveInsuranceRecord::create([
            ...$data,
            'user_id' => $user,
            'duration_days' => $start->diffInDays($asOf) + 1,
            'registered_by' => $request->user()?->id,
        ]);

        return response()->json(['record' => $record], 201);
    }

    public function updateProfile(Request $request, int $user): JsonResponse
    {
        $position = EmployeePosition::where('user_id', $user)->firstOrFail();
        $data = $request->validate([
            'birth_certificate_serial' => 'nullable|string|max:100',
            'national_card_serial' => 'nullable|string|max:100',
            'birth_place' => 'nullable|string|max:150',
            'birth_issue_place' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:2000',
            'marriage_date' => 'nullable|date',
            'divorce_date' => 'nullable|date',
        ]);

        $profile = EmployeeArchiveProfile::updateOrCreate(['user_id' => $user], $data);
        $identity = $this->archiveIdentityData(app(EmployeeService::class)->getEmploymentInfo($position->gt_employee_id, (string) $position->personnel_code));
        return response()->json(['profile' => array_merge($profile->toArray(), array_filter($identity, fn ($value) => $value !== null && $value !== ''))]);
    }

    public function updateRelative(Request $request, int $user, int $relative): JsonResponse
    {
        $record = EmployeeRelative::where('user_id', $user)->findOrFail($relative);
        $data = $request->validate([
            'birth_place' => 'nullable|string|max:150',
            'birth_issue_place' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:2000',
            'marriage_date' => 'nullable|date',
            'archive_is_divorced' => 'required|boolean',
            'divorce_date' => 'required_if:archive_is_divorced,1|nullable|date',
            'archive_is_deceased' => 'required|boolean',
            'child_birth_date' => 'nullable|date',
            'death_date' => 'required_if:archive_is_deceased,1|nullable|date',
            'archive_dependent_active' => 'required|boolean',
        ]);
        if ((int) $record->relation_code === 3) {
            unset($data['phone']);
        }
        if ((int) $record->relation_code !== 3) {
            $data['archive_is_divorced'] = false;
            $data['divorce_date'] = null;
        }
        if (!$data['archive_is_divorced']) {
            $data['divorce_date'] = null;
        }
        if (!$data['archive_is_deceased']) {
            $data['death_date'] = null;
        }
        if (in_array((int) $record->relation_code, [7, 8], true)
            && $record->birth_date
            && $record->birth_date->lte(now()->subYears(18))) {
            $data['archive_dependent_active'] = false;
        }
        if ($data['archive_is_deceased']) {
            $data['archive_dependent_active'] = false;
        }
        $record->fill($data)->save();

        return response()->json(['relative' => $record->fresh()]);
    }

    public function upload(Request $request, int $user): JsonResponse
    {
        EmployeePosition::where('user_id', $user)->firstOrFail();
        $data = $request->validate([
            'document_type' => 'required|in:' . implode(',', self::DOCUMENT_TYPES),
            'contract_year' => 'nullable|integer|min:1|max:100',
            'relative_id' => 'nullable|integer|exists:employee_relatives,id',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'document_date' => 'nullable|date',
            'description' => 'nullable|string|max:2000',
        ]);
        if ($data['document_type'] === 'personnel_photo') {
            abort_unless(in_array($data['file']->getMimeType(), ['image/jpeg', 'image/png'], true), 422, 'عکس پرسنلی باید JPG یا PNG باشد.');
        }
        if (!empty($data['relative_id'])) {
            abort_if($data['document_type'] === 'employment_contract', 422, 'قرارداد باید به پرونده اصلی پرسنل متصل باشد.');
            EmployeeRelative::where('user_id', $user)->findOrFail($data['relative_id']);
        }
        if ($data['document_type'] === 'employment_contract' && !empty($data['contract_year'])) {
            $position = EmployeePosition::where('user_id', $user)->firstOrFail();
            $employment = app(EmployeeService::class)->getEmploymentInfo($position->gt_employee_id, (string) $position->personnel_code);
            $expectedYears = $this->expectedContractYears($employment['employment_date'] ?? null);
            abort_if(!in_array((int) $data['contract_year'], $expectedYears, true), 422, 'سال قرارداد خارج از سابقه استخدام پرسنل است.');
        }

        $file = $data['file'];
        $path = $file->store("hr-archive/{$user}", 'local');
        $document = EmployeeArchiveDocument::create([
            'user_id' => $user,
            'relative_id' => $data['relative_id'] ?? null,
            'document_type' => $data['document_type'],
            'contract_year' => $data['contract_year'] ?? null,
            'original_name' => $file->getClientOriginalName(),
            'disk_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()?->id,
            'document_date' => $data['document_date'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        $avatarUrl = null;
        if ($data['document_type'] === 'personnel_photo' && empty($data['relative_id'])) {
            $employee = \Modules\Auth\App\Models\User::findOrFail($user);
            $previousAvatar = $employee->avatar;
            $avatarPath = $file->store('avatars', 'public');
            $employee->update(['avatar' => $avatarPath]);
            if ($previousAvatar && $previousAvatar !== $avatarPath) {
                Storage::disk('public')->delete($previousAvatar);
            }
            $avatarUrl = Storage::disk('public')->url($avatarPath);
        }

        return response()->json(['document' => $this->documentPayload($document), 'avatar' => $avatarUrl], 201);
    }

    public function download(int $user, int $document)
    {
        $record = EmployeeArchiveDocument::where('user_id', $user)->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($record->disk_path), 404);
        return Storage::disk('local')->download($record->disk_path, $record->original_name);
    }

    public function destroy(int $user, int $document): JsonResponse
    {
        $record = EmployeeArchiveDocument::where('user_id', $user)->findOrFail($document);
        Storage::disk('local')->delete($record->disk_path);
        $record->delete();
        return response()->json(['message' => 'مدرک حذف شد.']);
    }

    public function report(): JsonResponse
    {
        $required = ['birth_certificate', 'national_card', 'military_service', 'personnel_photo'];
        $documentCounts = EmployeeArchiveDocument::query()
            ->whereIn('document_type', $required)
            ->whereNull('relative_id')
            ->selectRaw('user_id, COUNT(DISTINCT document_type) as completed')
            ->groupBy('user_id')->pluck('completed', 'user_id');
        $rows = EmployeePosition::with('user:id,name,national_code,personnel_code')
            ->orderBy('personnel_code')->get()->map(function ($position) use ($required, $documentCounts) {
                $completed = (int) ($documentCounts[$position->user_id] ?? 0);
                return [
                    'user_id' => $position->user_id,
                    'name' => $position->user?->name,
                    'national_code' => $position->user?->national_code,
                    'personnel_code' => $position->personnel_code,
                    'completed' => $completed,
                    'required' => count($required),
                    'percent' => (int) round($completed * 100 / count($required)),
                ];
            });

        return response()->json([
            'summary' => ['employees' => $rows->count(), 'complete' => $rows->where('percent', 100)->count()],
            'employees' => $rows,
        ]);
    }

    private function documentPayload(EmployeeArchiveDocument $doc): array
    {
        return [
            'id' => $doc->id, 'user_id' => $doc->user_id, 'relative_id' => $doc->relative_id,
            'document_type' => $doc->document_type, 'original_name' => $doc->original_name,
            'contract_year' => $doc->contract_year,
            'mime_type' => $doc->mime_type, 'size' => $doc->size,
            'document_date' => $doc->document_date, 'description' => $doc->description,
            'created_at' => $doc->created_at,
        ];
    }

    private function archiveIdentityData(?array $employment): array
    {
        return [
            'birth_certificate_serial' => $employment['birth_certificate_serial'] ?? null,
            'birth_place' => $employment['birth_place'] ?? null,
            'birth_issue_place' => $employment['birth_issue_place'] ?? null,
        ];
    }

    private function expectedContractYears($employmentDate): array
    {
        if (!$employmentDate) return [];

        try {
            $start = Carbon::parse($employmentDate)->startOfDay();
        } catch (\Throwable $e) {
            return [];
        }
        if ($start->isFuture()) return [];

        $years = max(1, (int) $start->diffInYears(now()->startOfDay()));
        return range(1, $years);
    }
}
