<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(User::with(['role', 'tenant'])->latest()->paginate());
    }

    public function store(UserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['tenant_id'] = $data['tenant_id'] ?? $request->user()->tenant_id;

        $user = User::create($data);
        $this->auditLogService->log('user.created', $user, ['email' => $user->email], $request);

        return response()->json($user->load(['role', 'tenant']), 201);
    }
}
