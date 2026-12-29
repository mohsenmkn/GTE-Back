<?php

namespace Modules\ApiManagement\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ApiClientController extends Controller
{
    private const PREFIX = 'api-management:';

    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()
            ->where('name', 'like', self::PREFIX . '%')
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at'])
            ->map(function ($token) {
                $token->unit_ids = collect($token->abilities)
                    ->filter(fn ($ability) => str_starts_with($ability, 'hr:attendance:kasra-unit:'))
                    ->map(fn ($ability) => (int) substr($ability, strlen('hr:attendance:kasra-unit:')))
                    ->values();

                return $token;
            });

        return response()->json(['clients' => $tokens]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\p{M}\p{N} ._\-\x{200c}]+$/u'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['required', 'string', Rule::in(['hr:employees:read', 'hr:hierarchy:read', 'hr:attendance:read', 'warehouse:stock:read'])],
            'unit_ids' => [Rule::requiredIf(fn () => is_array($request->input('abilities')) && in_array('hr:attendance:read', $request->input('abilities'), true)), 'array', 'min:1'],
            'unit_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        if (in_array('hr:attendance:read', $data['abilities'], true)) {
            $unitIds = array_map('intval', $data['unit_ids']);
            $placeholders = implode(',', array_fill(0, count($unitIds), '?'));
            $existingUnitIds = collect(DB::connection('kasra')->select(
                "SELECT DepartmentID FROM [Pub].[Department] WHERE DepartmentID IN ({$placeholders})",
                $unitIds
            ))->pluck('DepartmentID')->map(fn ($id) => (int) $id)->all();

            if (count(array_unique($unitIds)) !== count($existingUnitIds)) {
                return response()->json([
                    'message' => 'یک یا چند واحد انتخاب‌شده در سلسله‌مراتب سامانه کسرا وجود ندارد.',
                    'errors' => ['unit_ids' => ['واحدهای انتخاب‌شده را دوباره بررسی کنید.']],
                ], 422);
            }
        }

        $abilities = array_values(array_unique($data['abilities']));
        foreach (array_unique($data['unit_ids'] ?? []) as $unitId) {
            if (in_array('hr:attendance:read', $abilities, true)) {
                $abilities[] = 'hr:attendance:kasra-unit:' . (int) $unitId;
            }
        }
        $token = $request->user()->createToken(
            self::PREFIX . $data['name'],
            $abilities,
            isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null
        );

        return response()->json([
            'client' => [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'abilities' => $token->accessToken->abilities,
                'expires_at' => $token->accessToken->expires_at,
            ],
            'token' => $token->plainTextToken,
            'message' => 'این توکن فقط همین بار نمایش داده می‌شود؛ آن را در محل امن نگهداری کنید.',
        ], 201);
    }

    public function units(): JsonResponse
    {
        $units = DB::connection('kasra')->select("
            ;WITH DeptTree AS
            (
                SELECT DepartmentID, ParentID, Name AS title, 0 AS level,
                    CAST(Name AS NVARCHAR(2000)) AS sort_path
                FROM [Pub].[Department]
                WHERE ParentID = 0
                UNION ALL
                SELECT d.DepartmentID, d.ParentID, d.Name, dt.level + 1,
                    CAST(dt.sort_path + N' > ' + d.Name AS NVARCHAR(2000))
                FROM [Pub].[Department] AS d
                INNER JOIN DeptTree AS dt ON d.ParentID = dt.DepartmentID
            )
            SELECT DepartmentID AS id, ParentID AS parent_id, title, level
            FROM DeptTree
            ORDER BY sort_path
            OPTION (MAXRECURSION 100)
        ");

        return response()->json(['units' => $units]);
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $deleted = $request->user()->tokens()
            ->whereKey($token)
            ->where('name', 'like', self::PREFIX . '%')
            ->delete();

        abort_unless($deleted, 404);

        return response()->json(['message' => 'دسترسی API لغو شد.']);
    }
}
