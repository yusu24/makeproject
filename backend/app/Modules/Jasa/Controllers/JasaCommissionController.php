<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Services\JasaService;
use Illuminate\Http\Request;

class JasaCommissionController extends Controller
{
    public function __construct(protected JasaService $jasaService) {}

    public function index(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        return response()->json([
            'data' => $this->jasaService->getCommissionSummary($month)
        ]);
    }
}
