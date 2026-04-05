<?php

namespace App\Http\Middleware;

use App\Core\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ModuleGuard
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $module The module name (jasa, retail, budidaya)
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $tenant = $this->tenantService->getTenant();

        if (!$tenant) {
            return response()->json(['message' => 'Tenant context required for this module.'], 403);
        }

        // Global super admin can access everything
        if ($request->user() && $request->user()->isSuperAdmin()) {
            return $next($request);
        }

        // Check if tenant category matches or includes the required module
        // For simplicity, we assume tenant has ONE category that maps to a module
        if (strtolower($tenant->category) !== strtolower($module)) {
             return response()->json([
                 'message' => "This tenant (category: {$tenant->category}) does not have access to the {$module} module."
             ], 403);
        }


        return $next($request);
    }
}
