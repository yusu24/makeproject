<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Services\JasaService;

class JasaDashboardController extends Controller
{
    public function __construct(protected JasaService $jasaService) {}

    public function index()
    {
        return response()->json(['data' => $this->jasaService->getDashboardStats()]);
    }
}
