<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expense;
use App\Models\Vendor;
use App\Models\BankAccount;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    public function gst(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Output GST (From Invoices)
        $invoices = Invoice::whereBetween('issue_date', [$startDate, $endDate])->get();
        $totalOutputGst = $invoices->sum('tax_amount');
        
        // Input GST (From Expenses)
        $expenses = Expense::whereBetween('date', [$startDate, $endDate])->get();
        $totalInputGst = $expenses->sum('gst_amount');

        $netGstPayable = $totalOutputGst - $totalInputGst;

        return view('financial.reports.gst', compact(
            'startDate', 'endDate', 'invoices', 'expenses', 
            'totalOutputGst', 'totalInputGst', 'netGstPayable'
        ));
    }

    public function outstanding(Request $request)
    {
        // Get subscribers with unpaid invoices
        $subscribers = Subscriber::whereHas('invoices', function($q) {
            $q->where('status', 'Unpaid');
        })->with(['invoices' => function($q) {
            $q->where('status', 'Unpaid');
        }])->get();

        $totalOutstanding = 0;
        $outstandingList = [];

        foreach ($subscribers as $sub) {
            $due = $sub->invoices->sum('total_amount');
            $totalOutstanding += $due;
            
            $oldestInvoice = $sub->invoices->min('due_date');
            $daysOverdue = Carbon::parse($oldestInvoice)->diffInDays(Carbon::now(), false);
            
            $outstandingList[] = (object)[
                'subscriber' => $sub,
                'amount_due' => $due,
                'days_overdue' => $daysOverdue > 0 ? (int)$daysOverdue : 0,
                'invoice_count' => $sub->invoices->count()
            ];
        }

        // Sort by amount due descending
        usort($outstandingList, function($a, $b) {
            return $b->amount_due <=> $a->amount_due;
        });

        return view('financial.reports.outstanding', compact('outstandingList', 'totalOutstanding'));
    }

    public function banks(Request $request)
    {
        $accounts = BankAccount::all();
        $totalBalance = $accounts->sum('current_balance');
        return view('financial.reports.banks', compact('accounts', 'totalBalance'));
    }

    public function vendors(Request $request)
    {
        $vendors = Vendor::with('expenses')->get();
        return view('financial.reports.vendors', compact('vendors'));
    }

    public function scheduled(Request $request)
    {
        // Static view for now, represents scheduled cron jobs for reports
        $reports = [
            (object)['name' => 'Daily Collection Summary', 'frequency' => 'Daily at 11 PM', 'status' => 'Active', 'recipients' => 'admin@isp.com'],
            (object)['name' => 'Weekly Outstanding Debtors', 'frequency' => 'Every Monday 8 AM', 'status' => 'Active', 'recipients' => 'accounts@isp.com'],
            (object)['name' => 'Monthly P&L Statement', 'frequency' => '1st of every Month', 'status' => 'Active', 'recipients' => 'management@isp.com'],
        ];
        
        return view('financial.reports.scheduled', compact('reports'));
    }

    public function cashFlow(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Simplistic Cash Flow: Opening Balance (from Bank Accounts), Cash In (Paid Invoices), Cash Out (Paid Expenses)
        $openingBalance = BankAccount::sum('opening_balance');
        
        $cashIn = Invoice::where('status', 'Paid')
                         ->whereBetween('issue_date', [$startDate, $endDate])
                         ->sum('total_amount');
                         
        $cashOut = Expense::whereBetween('date', [$startDate, $endDate])
                          ->sum('total_amount');

        $netCashFlow = $cashIn - $cashOut;
        $closingBalance = $openingBalance + $netCashFlow;

        return view('financial.reports.cash-flow', compact(
            'startDate', 'endDate', 'openingBalance', 'cashIn', 'cashOut', 'netCashFlow', 'closingBalance'
        ));
    }

    public function agr(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Gross Revenue from Invoices
        $invoices = Invoice::whereBetween('issue_date', [$startDate, $endDate])->get();
        $grossRevenue = $invoices->sum('total_amount');
        $taxAmount = $invoices->sum('tax_amount');
        $netSales = $grossRevenue - $taxAmount;

        // Deductions (Bandwidth/Transit/Interconnect costs from Expenses)
        $bandwidthExpenses = Expense::with(['category', 'vendor'])
            ->whereBetween('date', [$startDate, $endDate])
            ->where(function($q) {
                $q->whereHas('category', function($catQ) {
                    $catQ->where('name', 'LIKE', '%bandwidth%')
                         ->orWhere('name', 'LIKE', '%transit%')
                         ->orWhere('name', 'LIKE', '%interconnect%')
                         ->orWhere('name', 'LIKE', '%upstream%');
                })
                ->orWhere('notes', 'LIKE', '%bandwidth%')
                ->orWhere('notes', 'LIKE', '%transit%');
            })->get();

        $totalDeductions = $bandwidthExpenses->sum('total_amount');

        // Adjusted Gross Revenue (AGR)
        $agr = max(0, $grossRevenue - $totalDeductions - $taxAmount);

        // ISP License Fee (8% of AGR as per TRAI/DoT guidelines)
        $licenseFeeRate = 0.08;
        $licenseFeePayable = $agr * $licenseFeeRate;

        // ARPU Calculation
        $activeSubscribersCount = Subscriber::where('status', 'Active')->count();
        $arpu = $activeSubscribersCount > 0 ? round($grossRevenue / $activeSubscribersCount, 2) : 0;

        // Monthly Breakdown
        $monthlyBreakdown = [];
        $periodStart = Carbon::parse($startDate)->startOfMonth();
        $periodEnd = Carbon::parse($endDate)->endOfMonth();

        while ($periodStart->lte($periodEnd)) {
            $mStart = $periodStart->copy()->startOfMonth()->format('Y-m-d');
            $mEnd = $periodStart->copy()->endOfMonth()->format('Y-m-d');
            $mLabel = $periodStart->format('M Y');

            $mGross = Invoice::whereBetween('issue_date', [$mStart, $mEnd])->sum('total_amount');
            $mTax = Invoice::whereBetween('issue_date', [$mStart, $mEnd])->sum('tax_amount');
            $mDeductions = Expense::whereBetween('date', [$mStart, $mEnd])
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

            $mAgr = max(0, $mGross - $mDeductions - $mTax);
            $mFee = $mAgr * $licenseFeeRate;

            $monthlyBreakdown[] = (object)[
                'month' => $mLabel,
                'gross' => $mGross,
                'tax' => $mTax,
                'deductions' => $mDeductions,
                'agr' => $mAgr,
                'license_fee' => $mFee
            ];

            $periodStart->addMonth();
        }

        if ($request->input('export') === 'csv') {
            $filename = "AGR_ARG_Report_{$startDate}_to_{$endDate}.csv";
            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $callback = function() use ($monthlyBreakdown, $grossRevenue, $totalDeductions, $taxAmount, $agr, $licenseFeePayable) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['AGR / ARG (Adjusted Gross Revenue) Report']);
                fputcsv($file, ['Gross Revenue', $grossRevenue]);
                fputcsv($file, ['GST / Taxes', $taxAmount]);
                fputcsv($file, ['Allowable Deductions (Bandwidth/Transit)', $totalDeductions]);
                fputcsv($file, ['Adjusted Gross Revenue (AGR)', $agr]);
                fputcsv($file, ['DoT License Fee Payable (8%)', $licenseFeePayable]);
                fputcsv($file, []);
                fputcsv($file, ['Month', 'Gross Revenue', 'Taxes/GST', 'Allowable Deductions', 'AGR', 'License Fee (8%)']);

                foreach ($monthlyBreakdown as $row) {
                    fputcsv($file, [$row->month, $row->gross, $row->tax, $row->deductions, $row->agr, $row->license_fee]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('financial.reports.agr', compact(
            'startDate', 'endDate', 'grossRevenue', 'taxAmount', 'netSales',
            'bandwidthExpenses', 'totalDeductions', 'agr', 'licenseFeeRate',
            'licenseFeePayable', 'activeSubscribersCount', 'arpu', 'monthlyBreakdown'
        ));
    }
}
