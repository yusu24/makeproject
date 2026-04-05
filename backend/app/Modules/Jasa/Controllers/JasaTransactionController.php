<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaTransactionRepository;
use App\Modules\Jasa\Services\JasaService;
use Illuminate\Http\Request;

class JasaTransactionController extends Controller
{
    public function __construct(
        protected JasaTransactionRepository $repo,
        protected JasaService $jasaService
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['payment_status', 'status', 'date_from', 'date_to']);
        return response()->json($this->repo->getAll($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:jasa_customers,id',
            'booking_id' => 'nullable|exists:jasa_bookings,id',
            'transaction_date' => 'required|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,transfer,qris,credit',
            'payment_status' => 'nullable|in:unpaid,partial,paid',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'nullable|exists:jasa_services,id',
            'items.*.description' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.discount' => 'nullable|numeric|min:0',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function updatePayment(Request $request, string $id)
    {
        $data = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|in:cash,transfer,qris,credit',
        ]);
        return response()->json(['data' => $this->repo->updatePayment($id, $data)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }

    public function financialReport(Request $request)
    {
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);
        return response()->json([
            'data' => $this->jasaService->getFinancialReport(
                $request->date_from,
                $request->date_to
            )
        ]);
    }
}
