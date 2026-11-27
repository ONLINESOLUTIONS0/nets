<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Vendor;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['category', 'vendor']);
        
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->filled('category_id') && $request->category_id !== 'All') {
            $query->where('expense_category_id', $request->category_id);
        }

        $expenses = $query->orderBy('date', 'desc')->get();
        $categories = ExpenseCategory::all();
        $vendors = Vendor::all();

        $totalExpense = $expenses->sum('total_amount');
        $totalGst = $expenses->sum('gst_amount');

        return view('financial.expenses.index', compact('expenses', 'categories', 'vendors', 'totalExpense', 'totalGst'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'amount' => 'required|numeric',
            'gst_amount' => 'required|numeric',
            'date' => 'required|date',
            'payment_method' => 'required|string'
        ]);

        $data = $request->all();
        $data['total_amount'] = $request->amount + $request->gst_amount;
        $data['status'] = 'Paid'; // Assuming logged expenses are paid, or make it dynamic later

        $expense = Expense::create($data);

        \App\Models\AuditLog::log('Financial', 'Log Expense', "Logged expense #{$expense->id} of ₹{$expense->total_amount} via {$expense->payment_method}.");

        return redirect()->route('expenses.index')->with('success', 'Expense logged successfully.');
    }
}
