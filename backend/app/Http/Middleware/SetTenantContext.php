<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = $user?->tenant;

        if ($user && ! $tenant) {
            return response()->json(['message' => 'User is not attached to a tenant workspace.'], 403);
        }

        if ($request->filled('tenant_slug') && $user?->role?->name === 'Super Admin') {
            $tenant = Tenant::query()->where('slug', $request->string('tenant_slug'))->first() ?? $tenant;
        }

        $this->tenantContext->setTenant($tenant);

        return $next($request);
    }
}
