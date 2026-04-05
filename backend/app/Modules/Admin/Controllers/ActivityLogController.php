<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with(['tenant', 'user'])->orderBy('created_at', 'desc');

        if ($request->has('type') && $request->type !== 'All Activities') {
            $query->where('action', $request->type);
        }

        return response()->json($query->paginate(20));
    }
}
