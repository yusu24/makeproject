<?php

namespace App\Modules\Retail\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BaseRetailController extends Controller
{
    /**
     * Get the current tenant ID from the request header.
     */
    protected function getTenantId(Request $request): ?string
    {
        return $request->header('X-Tenant-ID') ?? $request->user()?->tenant_id;
    }

    /**
     * Standard success response.
     */
    protected function successResponse($data, string $message = 'Success', int $code = 200)
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Standard error response.
     */
    protected function errorResponse(string $message, int $code = 400)
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], $code);
    }
}
