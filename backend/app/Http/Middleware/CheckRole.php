<?php

namespace App\Http\Middleware;

use App\Core\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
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
     * @param  string  $role Required role (comma separated)
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tenantId = $this->tenantService->getTenantId();
        $roles = explode('|', $role);

        if (!$user->hasRole($roles, $tenantId)) {
            return response()->json([
                'message' => 'Unauthorized action.',
                'required_roles' => $roles
            ], 403);
        }

        return $next($request);
    }
}
