<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrDashboardRepository;

class MfrDashboardController extends Controller
{
    public function __construct(protected MfrDashboardRepository $repo) {}

    public function index()
    {
        return response()->json(['data' => $this->repo->getSummary()]);
    }
}
