<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ProfitLossController extends Controller
{
    public function index(Request $request)
    {
        // Default to current year
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));

        // Revenue (Invoiced)
        $revenueQuery = Invoice::whereBetween('issue_date', [$startDate, $endDate]);
        $totalRevenue = (clone $revenueQuery)->sum('subtotal'); // AGR / Net Revenue without GST
        $totalGstCollected = (clone $revenueQuery)->sum('tax_amount');
        
        // Expenses
        $expenseQuery = Expense::whereBetween('date', [$startDate, $endDate]);
        $totalExpenses = (clone $expenseQuery)->sum('amount'); // Base amount
        $totalGstPaid = (clone $expenseQuery)->sum('gst_amount'); // Input GST

        $netProfit = $totalRevenue - $totalExpenses;
        $netGstLiability = $totalGstCollected - $totalGstPaid;

        return view('financial.profit-loss', compact(
            'startDate', 'endDate',
            'totalRevenue', 'totalExpenses',
            'netProfit', 'totalGstCollected', 'totalGstPaid', 'netGstLiability'
        ));
    }
}
