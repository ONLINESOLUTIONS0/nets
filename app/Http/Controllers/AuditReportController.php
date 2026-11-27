<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use Carbon\Carbon;

class AuditReportController extends Controller
{
    private function buildQuery(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        $query = Invoice::whereBetween('issue_date', [$startDate, $endDate])->with('subscriber');

        if ($request->filled('status') && $request->status !== 'All') {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan_id') && $request->plan_id !== 'All') {
            $query->whereHas('subscriber', function($q) use ($request) {
                $q->where('plan_id', $request->plan_id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('subscriber', function($sq) use ($search) {
                      $sq->where('full_name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('pppoe_username', 'like', "%{$search}%");
                  });
            });
        }

        return [$query, $startDate, $endDate];
    }

    public function index(Request $request)
    {
        [$invoicesQuery, $startDate, $endDate] = $this->buildQuery($request);

        // Financials
        $totalGross = (clone $invoicesQuery)->sum('total_amount');
        $totalCollected = (clone $invoicesQuery)->where('status', 'Paid')->sum('total_amount');
        $totalPending = (clone $invoicesQuery)->where('status', 'Unpaid')->sum('total_amount');
        
        // GST Liability
        $totalGst = (clone $invoicesQuery)->sum('tax_amount');
        
        // AGR
        $totalAgr = (clone $invoicesQuery)->sum('subtotal');

        // Raw Data
        $invoices = (clone $invoicesQuery)->orderBy('issue_date', 'desc')->get();
        $plans = \App\Models\Plan::all();

        return view('audit-reports', compact(
            'startDate', 'endDate',
            'totalGross', 'totalCollected', 'totalPending',
            'totalGst', 'totalAgr',
            'invoices', 'plans', 'request'
        ));
    }

    public function exportCsv(Request $request)
    {
        [$invoicesQuery, $startDate, $endDate] = $this->buildQuery($request);
        $invoices = $invoicesQuery->orderBy('issue_date', 'desc')->get();

        $filename = "audit_report_{$startDate}_to_{$endDate}.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($invoices) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Invoice Number', 'Issue Date', 'Subscriber Name', 'Username', 'Plan', 'Subtotal (AGR)', 'Tax Amount (GST)', 'Total Amount', 'Status']);

            foreach ($invoices as $inv) {
                fputcsv($file, [
                    $inv->invoice_number,
                    $inv->issue_date,
                    $inv->subscriber->full_name ?? 'Unknown',
                    $inv->subscriber->pppoe_username ?? $inv->subscriber->username ?? '',
                    $inv->subscriber->plan->plan_name ?? 'N/A',
                    $inv->subtotal,
                    $inv->tax_amount,
                    $inv->total_amount,
                    $inv->status
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
