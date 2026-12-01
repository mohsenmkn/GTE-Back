<?php

namespace Modules\ApiManagement\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\HR\App\Models\OrganizationalUnit;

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
                    ->filter(fn ($ability) => str_starts_with($ability, 'hr:attendance:unit:'))
                    ->map(fn ($ability) => (int) substr($ability, strlen('hr:attendance:unit:')))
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
            'abilities.*' => ['required', 'string', Rule::in(['hr:employees:read', 'hr:hierarchy:read', 'hr:attendance:read'])],
            'unit_ids' => [Rule::requiredIf(fn () => is_array($request->input('abilities')) && in_array('hr:attendance:read', $request->input('abilities'), true)), 'array', 'min:1'],
            'unit_ids.*' => ['required', 'integer', 'distinct', Rule::exists('organizational_units', 'id')->where('is_active', true)->whereNotNull('gt_department_id')],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $abilities = array_values(array_unique($data['abilities']));
        foreach (array_unique($data['unit_ids'] ?? []) as $unitId) {
            if (in_array('hr:attendance:read', $abilities, true)) {
                $abilities[] = 'hr:attendance:unit:' . (int) $unitId;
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
        $units = OrganizationalUnit::query()
            ->where('is_active', true)
            ->whereNotNull('gt_department_id')
            ->orderBy('path')
            ->orderBy('title')
            ->get(['id', 'parent_id', 'title', 'level']);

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
