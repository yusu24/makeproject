<?php

namespace App\Modules\Jasa\Services;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaBooking;
use App\Modules\Jasa\Models\JasaCommission;
use App\Modules\Jasa\Models\JasaCustomer;
use App\Modules\Jasa\Models\JasaEmployee;
use App\Modules\Jasa\Models\JasaExpense;
use App\Modules\Jasa\Models\JasaTransaction;
use App\Modules\Jasa\Models\JasaTransactionItem;
use App\Modules\Jasa\Models\JasaWorkOrder;
use Illuminate\Support\Facades\DB;

class JasaService
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getDashboardStats(): array
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // Revenue this month
        $revenueThisMonth = JasaTransaction::where('payment_status', 'paid')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        $revenueLastMonth = JasaTransaction::where('payment_status', 'paid')
            ->whereBetween('transaction_date', [$startOfLastMonth, $endOfLastMonth])
            ->sum('total_amount');

        // Transactions this month
        $transactionsThisMonth = JasaTransaction::whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->count();

        // Active bookings today
        $todayBookings = JasaBooking::whereDate('scheduled_at', today())
            ->whereIn('status', ['pending', 'confirmed', 'on_process'])
            ->count();

        // Active work orders
        $activeWorkOrders = JasaWorkOrder::whereIn('status', ['pending', 'in_progress', 'waiting_parts'])
            ->count();

        // Receivables (unpaid + partial)
        $receivables = JasaTransaction::whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('SUM(total_amount - paid_amount) as total')
            ->value('total') ?? 0;

        // Expenses this month
        $expensesThisMonth = JasaExpense::whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Net profit
        $netProfit = $revenueThisMonth - $expensesThisMonth;

        // Top services this month
        $topServices = JasaTransactionItem::join('jasa_transactions', 'jasa_transaction_items.transaction_id', '=', 'jasa_transactions.id')
            ->where('jasa_transactions.tenant_id', $this->tenantId)
            ->whereBetween('jasa_transactions.transaction_date', [$startOfMonth, $endOfMonth])
            ->groupBy('jasa_transaction_items.description')
            ->selectRaw('jasa_transaction_items.description as name, SUM(jasa_transaction_items.subtotal) as revenue, COUNT(*) as count')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        // Revenue chart (last 6 months)
        $revenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $revenueChart[] = [
                'month' => $month->format('M Y'),
                'revenue' => JasaTransaction::where('payment_status', 'paid')
                    ->whereYear('transaction_date', $month->year)
                    ->whereMonth('transaction_date', $month->month)
                    ->sum('total_amount'),
                'expenses' => JasaExpense::whereYear('expense_date', $month->year)
                    ->whereMonth('expense_date', $month->month)
                    ->sum('amount'),
            ];
        }

        // Booking status distribution
        $bookingStats = JasaBooking::selectRaw('status, COUNT(*) as count')
            ->whereBetween('scheduled_at', [$startOfMonth, $endOfMonth])
            ->groupBy('status')
            ->pluck('count', 'status');

        return [
            'revenue_this_month' => (float) $revenueThisMonth,
            'revenue_last_month' => (float) $revenueLastMonth,
            'revenue_growth_percent' => $revenueLastMonth > 0
                ? round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100, 1)
                : 0,
            'transactions_this_month' => $transactionsThisMonth,
            'today_bookings' => $todayBookings,
            'active_work_orders' => $activeWorkOrders,
            'receivables' => (float) $receivables,
            'expenses_this_month' => (float) $expensesThisMonth,
            'net_profit' => (float) $netProfit,
            'total_customers' => JasaCustomer::count(),
            'total_employees' => JasaEmployee::where('is_active', true)->count(),
            'top_services' => $topServices,
            'revenue_chart' => $revenueChart,
            'booking_stats' => $bookingStats,
        ];
    }

    public function getCommissionSummary(string $month): array
    {
        $date = \Carbon\Carbon::parse($month)->startOfMonth();

        return JasaCommission::with('employee')
            ->where('period_month', $date->toDateString())
            ->selectRaw('employee_id, SUM(commission_amount) as total_commission, COUNT(*) as transaction_count, status')
            ->groupBy('employee_id', 'status')
            ->get()
            ->groupBy('employee_id')
            ->map(function ($items) {
                $employee = $items->first()->employee;
                return [
                    'employee' => $employee,
                    'total_commission' => $items->sum('total_commission'),
                    'transaction_count' => $items->sum('transaction_count'),
                    'status' => $items->first()->status,
                ];
            })
            ->values()
            ->toArray();
    }

    public function getFinancialReport(string $dateFrom, string $dateTo): array
    {
        $revenue = JasaTransaction::where('payment_status', 'paid')
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->sum('total_amount');

        $expenses = JasaExpense::whereBetween('expense_date', [$dateFrom, $dateTo])
            ->sum('amount');

        $expensesByCategory = JasaExpense::whereBetween('expense_date', [$dateFrom, $dateTo])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get();

        $receivables = JasaTransaction::whereIn('payment_status', ['unpaid', 'partial'])
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->selectRaw('SUM(total_amount - paid_amount) as total')
            ->value('total') ?? 0;

        return [
            'revenue' => (float) $revenue,
            'expenses' => (float) $expenses,
            'net_profit' => (float) ($revenue - $expenses),
            'receivables' => (float) $receivables,
            'expenses_by_category' => $expensesByCategory,
        ];
    }
}
