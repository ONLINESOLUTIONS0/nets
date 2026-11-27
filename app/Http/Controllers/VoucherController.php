<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $query = Voucher::with('journalEntries.account');
        
        if ($request->has('search')) {
            $query->where('voucher_number', 'like', '%' . $request->search . '%')
                  ->orWhere('narration', 'like', '%' . $request->search . '%');
        }

        $vouchers = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(50);
        $accounts = ChartOfAccount::orderBy('code', 'asc')->get();
        return view('vouchers.index', compact('vouchers', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:Payment,Receipt,Journal,Contra,Expense',
            'narration' => 'nullable|string',
            'entries' => 'required|array|min:2',
            'entries.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'entries.*.debit' => 'required|numeric|min:0',
            'entries.*.credit' => 'required|numeric|min:0',
        ]);

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($request->entries as $entry) {
            $totalDebit += (float)$entry['debit'];
            $totalCredit += (float)$entry['credit'];
        }

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return redirect()->back()->with('error', 'Debit and Credit totals must be equal for double-entry validation.');
        }

        if (round($totalDebit, 2) <= 0) {
            return redirect()->back()->with('error', 'Voucher amount must be greater than zero.');
        }

        DB::transaction(function () use ($request, $totalDebit) {
            // Auto generate voucher number based on type and id later, for now unique random
            $prefix = strtoupper(substr($request->type, 0, 3));
            $voucherNum = $prefix . '-' . date('Ymd') . '-' . rand(1000, 9999);

            $voucher = Voucher::create([
                'voucher_number' => $voucherNum,
                'date' => $request->date,
                'type' => $request->type,
                'total_amount' => $totalDebit,
                'narration' => $request->narration,
            ]);

            foreach ($request->entries as $entry) {
                if ($entry['debit'] > 0 || $entry['credit'] > 0) {
                    $voucher->journalEntries()->create([
                        'chart_of_account_id' => $entry['chart_of_account_id'],
                        'debit' => $entry['debit'],
                        'credit' => $entry['credit'],
                        'narration' => $entry['narration'] ?? null,
                    ]);

                    // Update account balance
                    $account = ChartOfAccount::find($entry['chart_of_account_id']);
                    // For Assets and Expenses, Debit increases balance. For Liabilities, Equity, Income, Credit increases balance.
                    if (in_array($account->type, ['Asset', 'Expense'])) {
                        $account->current_balance += $entry['debit'] - $entry['credit'];
                    } else {
                        $account->current_balance += $entry['credit'] - $entry['debit'];
                    }
                    $account->save();
                }
            }
        });

        return redirect()->route('vouchers.index')->with('success', 'Voucher created and posted successfully.');
    }
}
