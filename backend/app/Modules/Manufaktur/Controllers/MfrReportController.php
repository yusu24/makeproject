<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrReportRepository;
use Illuminate\Http\Request;
use Carbon\Carbon;

class MfrReportController extends Controller
{
    public function __construct(protected MfrReportRepository $repo) {}

    public function profitLoss(Request $request)
    {
        $from = $request->get('from', Carbon::now()->startOfMonth()->toDateString());
        $to   = $request->get('to', Carbon::now()->toDateString());
        return response()->json(['data' => $this->repo->profitLoss($from, $to)]);
    }

    public function hppPerProduct()
    {
        return response()->json(['data' => $this->repo->hppPerProduct()]);
    }

    public function marginAnalysis()
    {
        return response()->json(['data' => $this->repo->marginAnalysis()]);
    }

    public function woVariance()
    {
        return response()->json(['data' => $this->repo->woVariance()]);
    }
}
