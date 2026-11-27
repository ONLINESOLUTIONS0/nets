<?php

namespace App\Http\Controllers;

use App\Models\Invoice;

use Illuminate\Http\Request;

class InvoiceController extends Controller{

    public function index(Request $request)
    {
        $query = Invoice::with('subscriber');
        
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($outer) use ($search) {
                $outer->where('invoice_number', 'like', "%{$search}%")
                      ->orWhereHas('subscriber', function($q) use ($search) {
                          $q->where('username', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%");
                      });
            });
        }
        
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $items = $query->orderBy('issue_date', 'desc')->paginate(50);
        return view('invoices.index', compact('items'));
    }

    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Artisan::call('billing:generate-monthly');
        return redirect()->back()->with('success', \Illuminate\Support\Facades\Artisan::output() ?: 'Billing generation triggered successfully.');
    }

    public function show($id)
    {
        $invoice = Invoice::with(['subscriber.kyc', 'items', 'payments'])->findOrFail($id);

        if ($invoice->isExpired()) {
            if (!$invoice->hasLateFee()) {
                $invoice->applyLateFee();
                $invoice->refresh();
            }
        } else {
            if ($invoice->hasLateFee()) {
                $invoice->removeLateFee();
                $invoice->refresh();
            }
        }

        $depositAccounts = \App\Models\ChartOfAccount::where('type', 'Asset')->get();
        return view('invoices.show', compact('invoice', 'depositAccounts'));
    }

    public function print($id)
    {
        $invoice = Invoice::with(['subscriber.kyc', 'items', 'payments'])->findOrFail($id);

        if ($invoice->isExpired()) {
            if (!$invoice->hasLateFee()) {
                $invoice->applyLateFee();
                $invoice->refresh();
            }
        } else {
            if ($invoice->hasLateFee()) {
                $invoice->removeLateFee();
                $invoice->refresh();
            }
        }

        return view('invoices.print', compact('invoice'));
    }

    public function markAsPaid($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->status = 'Paid';
        $invoice->save();

        \App\Models\AuditLog::log('Billing', 'Mark Invoice Paid', "Invoice {$invoice->invoice_number} marked as Paid.");

        return redirect()->back()->with('success', 'Invoice marked as Paid.');
    }

    public function applyLateFee(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);

        $request->validate([
            'amount' => 'nullable|numeric|min:0'
        ]);

        $feeAmount = $request->input('amount', 50.00);

        if ($invoice->applyLateFee($feeAmount)) {
            \App\Models\AuditLog::log('Billing', 'Late Fee Applied', "Late payment fee of ₹{$feeAmount} applied to invoice {$invoice->invoice_number}.");
            return redirect()->back()->with('success', "Late Payment Fee of ₹{$feeAmount} applied successfully.");
        }

        return redirect()->back()->with('info', "Late Payment Fee already applied to this invoice.");
    }
}
