<?php

namespace App\Http\Controllers;

use App\Models\BillingAccount;
use App\Models\Subscriber;

use Illuminate\Http\Request;

class BillingAccountController extends Controller{

    public function index(Request $request)
    {
        $query = BillingAccount::query();
        
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $items = $query->orderBy('id', 'desc')->paginate(50);
        
        // Calculate Dashboard Stats
        $totalAccounts = BillingAccount::count();
        $activeAccounts = BillingAccount::where('status', 'active')->count();
        $totalBalance = BillingAccount::sum('balance');
        
        $unlinkedSubscribers = Subscriber::whereDoesntHave('billingAccount')->get();
        
        return view('billing-accounts.index', compact('items', 'totalAccounts', 'activeAccounts', 'totalBalance', 'unlinkedSubscribers'));
    }

    public function show($id)
    {
        $account = BillingAccount::with(['transactions' => function($q) {
            $q->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        }])->findOrFail($id);
        
        return view('billing-accounts.show', compact('account'));
    }

    public function importUser(Request $request)
    {
        $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
        ]);

        $subscriber = Subscriber::findOrFail($request->subscriber_id);

        if ($subscriber->billingAccount) {
            return redirect()->route('billing-accounts.index')->with('error', 'Subscriber already has a billing account.');
        }

        BillingAccount::create([
            'subscriber_id' => $subscriber->id,
            'name' => $subscriber->full_name,
            'type' => 'subscriber',
            'currency' => 'INR',
            'balance' => $subscriber->balance ?? 0,
            'status' => 'active',
            'description' => 'Ledger for subscriber ' . $subscriber->full_name,
        ]);

        return redirect()->route('billing-accounts.index')->with('success', 'Subscriber ledger account created successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'currency' => 'required|string|max:10',
            'balance' => 'numeric',
            'status' => 'required|string',
        ]);

        BillingAccount::create($request->all());
        return redirect()->route('billing-accounts.index')->with('success', 'Billing Account created successfully.');
    }

    public function update(Request $request, $id)
    {
        $account = BillingAccount::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'currency' => 'required|string|max:10',
            'status' => 'required|string',
        ]);

        $account->update($request->only(['name', 'type', 'currency', 'status', 'description']));
        return redirect()->route('billing-accounts.index')->with('success', 'Billing Account updated successfully.');
    }

    public function destroy($id)
    {
        $account = BillingAccount::findOrFail($id);
        if ($account->transactions()->count() > 0) {
            return redirect()->route('billing-accounts.index')->with('error', 'Cannot delete account with existing transactions.');
        }
        $account->delete();
        return redirect()->route('billing-accounts.index')->with('success', 'Billing Account deleted successfully.');
    }

    public function adjustBalance(Request $request, $id)
    {
        $account = BillingAccount::findOrFail($id);
        
        $request->validate([
            'amount' => 'required|numeric',
            'type' => 'required|in:credit,debit',
            'description' => 'required|string'
        ]);

        $amount = abs($request->amount);
        $newBalance = $request->type === 'credit' 
            ? $account->balance + $amount 
            : $account->balance - $amount;

        $account->transactions()->create([
            'type' => $request->type,
            'amount' => $amount,
            'balance_after' => $newBalance,
            'description' => $request->description,
        ]);

        $account->update(['balance' => $newBalance]);

        return redirect()->route('billing-accounts.index')->with('success', 'Balance adjusted successfully.');
    }
}
