<?php

namespace App\Http\Middleware;

use App\Core\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $request->header('X-Tenant-ID');
        Log::info('IdentifyTenant Middleware: ', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'X-Tenant-ID' => $tenantId,
            'user_id' => $request->user() ? $request->user()->id : null,
            'user_id_type' => $request->user() ? gettype($request->user()->id) : null,
            'db_connection' => DB::connection()->getName(),
            'db_name' => DB::connection()->getDatabaseName(),
        ]);

        if (!$tenantId) {
            // Fallback: If header is missing, try to get from user associations (common for single-tenant users or misconfigured clients)
            if ($request->user()) {
                $userTenant = $request->user()->tenants()->first();
                if ($userTenant) {
                    $tenantId = $userTenant->id;
                }
            }

            if (!$tenantId) {
                return $next($request);
            }
        }

        $tenant = $this->tenantService->resolveTenant($tenantId);

        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found. Please contact support.'], 404);
        }

        // Check if tenant is active
        $this->tenantService->setTenant($tenant);
        
        if (!$this->tenantService->checkActive()) {
            return response()->json(['message' => 'Tenant subscription expired or suspended.'], 403);
        }
        
        // Ensure user belongs to tenant (if authenticated)
        if ($request->user() && $request->user()->role !== 'super_admin') {
            // Check if user is associated with this tenant
            if (!$request->user()->tenants()->where('tenants.id', $tenantId)->exists()) {
                 return response()->json(['message' => 'Unauthorized access to this tenant.'], 403);
            }
        }

        return $next($request);
    }
}
