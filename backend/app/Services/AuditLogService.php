<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    public function log(string $action, ?Model $model = null, array $metadata = [], ?Request $request = null): void
    {
        AuditLog::create([
            'tenant_id' => $request?->user()?->tenant_id ?? $metadata['tenant_id'] ?? null,
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'auditable_type' => $model ? $model::class : null,
            'auditable_id' => $model?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
