<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $users = User::withoutGlobalScopes()
            ->with(['role', 'tenant'])
            ->where('email', $request->validated('email'))
            ->when(
                $request->validated('tenant_slug'),
                fn ($query, string $tenantSlug) => $query->whereHas('tenant', fn ($tenantQuery) => $tenantQuery->where('slug', $tenantSlug))
            )
            ->get();

        if ($users->count() > 1 && ! $request->validated('tenant_slug')) {
            return response()->json([
                'message' => 'Multiple tenant workspaces use this email. Provide tenant_slug to complete login.',
            ], 422);
        }

        $user = $users->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password) || ! $user->is_active) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        $plainToken = Str::random(60);
        $user->forceFill(['api_token' => Hash::make($plainToken)])->save();

        $this->auditLogService->log('login', $user, ['email' => $user->email, 'tenant_id' => $user->tenant_id], $request);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $plainToken,
            'user' => $user,
            'tenant' => $user->tenant,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill(['api_token' => null])->save();
        $this->auditLogService->log('logout', $user, [], $request);

        return response()->json(['message' => 'Logout successful.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'tenant']);

        return response()->json([
            'user' => $user,
            'tenant' => $user->tenant,
        ]);
    }
}
