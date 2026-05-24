<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(Setting::query()->pluck('value', 'key'));
    }

    public function update(Request $request): JsonResponse
    {
        foreach ($request->all() as $key => $value) {
            Setting::updateOrCreate(
                ['tenant_id' => $request->user()->tenant_id, 'key' => $key],
                ['value' => is_scalar($value) ? (string) $value : json_encode($value)]
            );
        }

        $this->auditLogService->log('settings.updated', null, $request->all(), $request);

        return response()->json(['message' => 'Settings updated successfully.']);
    }
}
