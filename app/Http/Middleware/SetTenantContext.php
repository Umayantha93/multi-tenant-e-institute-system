<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function __construct(private TenantContext $tenants) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->tenant_id) {
            $tenant = $user->tenant;

            if ($tenant === null || $tenant->status === TenantStatus::Suspended) {
                abort(403, 'This institute is suspended. Contact eInstitute.');
            }

            $this->tenants->tenantId = $user->tenant_id;
        }

        try {
            return $next($request);
        } finally {
            $this->tenants->tenantId = null;
            $this->tenants->bypass = false;
        }
    }
}
