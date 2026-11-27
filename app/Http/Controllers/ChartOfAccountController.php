<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\Request;

class ChartOfAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = ChartOfAccount::with('parent');
        
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
        }

        $accounts = $query->orderBy('code', 'asc')->paginate(50);
        $parents = ChartOfAccount::whereNull('parent_id')->get();
        return view('chart-of-accounts.index', compact('accounts', 'parents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:chart_of_accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:Asset,Liability,Equity,Income,Expense',
            'parent_id' => 'nullable|exists:chart_of_accounts,id',
        ]);

        ChartOfAccount::create($request->all());
        return redirect()->route('chart-of-accounts.index')->with('success', 'Account created successfully.');
    }

    public function update(Request $request, $id)
    {
        $account = ChartOfAccount::findOrFail($id);
        
        $request->validate([
            'code' => 'required|string|unique:chart_of_accounts,code,' . $id,
            'name' => 'required|string|max:255',
            'type' => 'required|in:Asset,Liability,Equity,Income,Expense',
            'parent_id' => 'nullable|exists:chart_of_accounts,id',
        ]);

        $account->update($request->all());
        return redirect()->route('chart-of-accounts.index')->with('success', 'Account updated successfully.');
    }

    public function destroy($id)
    {
        $account = ChartOfAccount::findOrFail($id);
        if ($account->journalEntries()->count() > 0) {
            return redirect()->route('chart-of-accounts.index')->with('error', 'Cannot delete account with existing transactions.');
        }
        if ($account->children()->count() > 0) {
            return redirect()->route('chart-of-accounts.index')->with('error', 'Cannot delete account with child accounts.');
        }
        $account->delete();
        return redirect()->route('chart-of-accounts.index')->with('success', 'Account deleted successfully.');
    }
}
