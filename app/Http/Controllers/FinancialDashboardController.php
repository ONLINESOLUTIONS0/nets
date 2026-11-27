<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\Subscriber;
use App\Models\BankAccount;
use App\Models\Plan;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialDashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. Time filter handling
        $filter = $request->input('filter', 'this_month');
        $customStart = $request->input('start_date');
        $customEnd = $request->input('end_date');

        $now = Carbon::now();

        switch ($filter) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case 'this_week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                break;
            case 'last_month':
                $startDate = $now->copy()->subMonth()->startOfMonth();
                $endDate = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'this_quarter':
                $startDate = $now->copy()->startOfQuarter();
                $endDate = $now->copy()->endOfQuarter();
                break;
            case 'this_year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'all_time':
                $startDate = Carbon::create(2020, 1, 1);
                $endDate = $now->copy()->endOfDay();
                break;
            case 'custom':
                $startDate = $customStart ? Carbon::parse($customStart)->startOfDay() : $now->copy()->startOfMonth();
                $endDate = $customEnd ? Carbon::parse($customEnd)->endOfDay() : $now->copy()->endOfMonth();
                break;
            case 'this_month':
            default:
                $filter = 'this_month';
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
        }

        $startDateStr = $startDate->format('Y-m-d');
        $endDateStr = $endDate->format('Y-m-d');

        // 2. High level Lifetime / Overall Stats
        $totalLifetimeRevenue = Invoice::sum('total_amount');
        $totalLifetimeCollected = Payment::sum('amount');
        $totalLifetimePending = Invoice::where('status', 'Unpaid')->sum('total_amount');
        $totalLifetimeExpenses = Expense::sum('total_amount');

        // 3. Filtered Period Metrics
        $periodInvoiced = Invoice::whereBetween('issue_date', [$startDateStr, $endDateStr])->sum('total_amount');
        
        $periodPayments = Payment::whereBetween('date', [$startDateStr, $endDateStr])->sum('amount');

        $periodExpenses = Expense::whereBetween('date', [$startDateStr, $endDateStr])->sum('total_amount');

        $periodNetProfit = $periodPayments - $periodExpenses;
        $periodProfitMargin = $periodPayments > 0 ? round(($periodNetProfit / $periodPayments) * 100, 1) : 0;

        // GST Breakdown for Period
        $outputGst = Invoice::whereBetween('issue_date', [$startDateStr, $endDateStr])->sum('tax_amount');
        $inputGst = Expense::whereBetween('date', [$startDateStr, $endDateStr])->sum('gst_amount');
        $netGstPayable = $outputGst - $inputGst;

        // Today & Month quick stats
        $todayInvoiceColl = Invoice::where('status', 'Paid')
            ->whereDate('issue_date', $now->format('Y-m-d'))
            ->sum('total_amount');
        $todayPaymentColl = Payment::whereDate('date', $now->format('Y-m-d'))
            ->whereNull('invoice_id')
            ->sum('amount');
        $todayCollection = $todayInvoiceColl + $todayPaymentColl;

        $thisMonthInvoiceColl = Invoice::where('status', 'Paid')
            ->whereMonth('issue_date', $now->month)
            ->whereYear('issue_date', $now->year)
            ->sum('total_amount');
        $thisMonthPaymentColl = Payment::whereMonth('date', $now->month)
            ->whereYear('date', $now->year)
            ->whereNull('invoice_id')
            ->sum('amount');
        $thisMonthCollection = $thisMonthInvoiceColl + $thisMonthPaymentColl;

        // Bank Balance
        $totalBankBalance = BankAccount::sum('current_balance');
        $bankAccountsCount = BankAccount::count();

        // Customer & ARPU Stats
        $activeCustomers = Subscriber::where('status', 'Active')->count();
        $suspendedCustomers = Subscriber::whereIn('status', ['Suspended', 'Expired'])->count();
        $totalCustomers = $activeCustomers + $suspendedCustomers;
        $arpu = $activeCustomers > 0 ? round($thisMonthCollection / $activeCustomers, 2) : 0;
        $collectionRate = $periodInvoiced > 0 ? round(($periodPayments / $periodInvoiced) * 100, 1) : 0;

        // 4. Monthly Trend (Last 12 Months for Chart)
        $chartMonths = [];
        $chartInvoiced = [];
        $chartCollected = [];
        $chartExpenses = [];
        $chartNetProfit = [];

        for ($i = 11; $i >= 0; $i--) {
            $m = Carbon::now()->subMonths($i);
            $mStart = $m->copy()->startOfMonth()->format('Y-m-d');
            $mEnd = $m->copy()->endOfMonth()->format('Y-m-d');
            $mLabel = $m->format('M Y');

            $inv = Invoice::whereBetween('issue_date', [$mStart, $mEnd])->sum('total_amount');
            $coll = Payment::whereBetween('date', [$mStart, $mEnd])->sum('amount');
            $exp = Expense::whereBetween('date', [$mStart, $mEnd])->sum('total_amount');
            $np = $coll - $exp;

            $chartMonths[] = $mLabel;
            $chartInvoiced[] = round((float)$inv, 2);
            $chartCollected[] = round((float)$coll, 2);
            $chartExpenses[] = round((float)$exp, 2);
            $chartNetProfit[] = round((float)$np, 2);
        }

        // 5. Payment Methods Breakdown (For Donut Chart)
        $paymentMethodsQuery = Payment::select('payment_method', DB::raw('SUM(amount) as total'))
            ->whereBetween('date', [$startDateStr, $endDateStr])
            ->groupBy('payment_method')
            ->get();
            
        $paymentMethods = [];
        foreach ($paymentMethodsQuery as $pm) {
            $key = $pm->payment_method ?: 'Direct / Cash';
            $paymentMethods[$key] = round((float)$pm->total, 2);
        }

        // 6. Expense Category Breakdown (For Donut Chart)
        $expenseCategoriesQuery = Expense::join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->select('expense_categories.name', DB::raw('SUM(expenses.total_amount) as total'))
            ->whereBetween('expenses.date', [$startDateStr, $endDateStr])
            ->groupBy('expense_categories.name')
            ->get();

        $expenseCategories = [];
        foreach ($expenseCategoriesQuery as $ec) {
            $expenseCategories[$ec->name] = round((float)$ec->total, 2);
        }

        // 7. Top Revenue Plans
        $topPlans = Subscriber::select('plan_name', DB::raw('COUNT(*) as sub_count'), DB::raw('SUM(monthly_price) as est_revenue'))
            ->whereNotNull('plan_name')
            ->where('plan_name', '!=', '')
            ->groupBy('plan_name')
            ->orderBy('est_revenue', 'desc')
            ->take(5)
            ->get();

        // 8. Recent Payments Table
        $recentPayments = Payment::with(['subscriber', 'invoice'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        // 9. Top Overdue Debtors
        $subscribersWithOverdue = Subscriber::whereHas('invoices', function($q) {
            $q->where('status', 'Unpaid');
        })->with(['invoices' => function($q) {
            $q->where('status', 'Unpaid');
        }])->get();

        $topDebtors = [];
        foreach ($subscribersWithOverdue as $sub) {
            $due = $sub->invoices->sum('total_amount');
            $oldestInvoiceDate = $sub->invoices->min('due_date');
            $daysOverdue = $oldestInvoiceDate ? Carbon::parse($oldestInvoiceDate)->diffInDays(Carbon::now(), false) : 0;
            
            $topDebtors[] = (object)[
                'subscriber' => $sub,
                'amount_due' => $due,
                'days_overdue' => max(0, (int)$daysOverdue),
                'invoice_count' => $sub->invoices->count()
            ];
        }
        usort($topDebtors, function($a, $b) {
            return $b->amount_due <=> $a->amount_due;
        });
        $topDebtors = array_slice($topDebtors, 0, 5);

        // 10. AGR Quick Estimate
        $bandwidthExpenses = Expense::whereBetween('date', [$startDateStr, $endDateStr])
            ->where(function($q) {
                $q->whereHas('category', function($catQ) {
                    $catQ->where('name', 'LIKE', '%bandwidth%')
                         ->orWhere('name', 'LIKE', '%transit%')
                         ->orWhere('name', 'LIKE', '%interconnect%')
                         ->orWhere('name', 'LIKE', '%upstream%');
                })
                ->orWhere('notes', 'LIKE', '%bandwidth%')
                ->orWhere('notes', 'LIKE', '%transit%');
            })->sum('total_amount');

        $agrEst = max(0, $periodInvoiced - $bandwidthExpenses - $outputGst);
        $dotLicenseFeeEst = $agrEst * 0.08;

        return view('financial.dashboard', compact(
            'filter', 'startDate', 'endDate', 'startDateStr', 'endDateStr',
            'totalLifetimeRevenue', 'totalLifetimeCollected', 'totalLifetimePending', 'totalLifetimeExpenses',
            'periodInvoiced', 'periodPayments', 'periodExpenses', 'periodNetProfit', 'periodProfitMargin',
            'outputGst', 'inputGst', 'netGstPayable',
            'todayCollection', 'thisMonthCollection', 'totalBankBalance', 'bankAccountsCount',
            'activeCustomers', 'suspendedCustomers', 'totalCustomers', 'arpu', 'collectionRate',
            'chartMonths', 'chartInvoiced', 'chartCollected', 'chartExpenses', 'chartNetProfit',
            'paymentMethods', 'expenseCategories', 'topPlans', 'recentPayments', 'topDebtors',
            'agrEst', 'dotLicenseFeeEst', 'bandwidthExpenses'
        ));
    }
}

