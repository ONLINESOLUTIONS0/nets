<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ResellerController extends Controller
{
    public function index()
    {
        $resellers = Reseller::with('user')->get();
        return view('resellers.index', compact('resellers'));
    }

    public function show($id)
    {
        $reseller = Reseller::with('user')->findOrFail($id);
        
        $lcos = \App\Models\Lco::with('user')->where('reseller_id', $reseller->user_id)->get();
        $lcoUserIds = $lcos->pluck('user_id')->toArray();
        
        $subscribers = \App\Models\Subscriber::where('user_id', $reseller->user_id)
                        ->orWhereIn('user_id', $lcoUserIds)
                        ->get();
                        
        $walletTransactions = \App\Models\WalletTransaction::where('user_id', $reseller->user_id)
                                ->orderBy('created_at', 'desc')
                                ->take(50)
                                ->get();
                                
        return view('resellers.show', compact('reseller', 'lcos', 'subscribers', 'walletTransactions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:6',
            'company_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:Active,Inactive',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'agreement_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        $user = User::create([
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role' => 'reseller',
            'is_admin' => 0
        ]);

        $agreementPath = null;
        if ($request->hasFile('agreement_file')) {
            $agreementPath = $request->file('agreement_file')->store('agreements/resellers', 'public');
        }

        Reseller::create([
            'user_id' => $user->id,
            'company_name' => $request->company_name,
            'phone' => $request->phone,
            'status' => $request->status,
            'commission_percent' => $request->commission_percent ?? 0,
            'agreement_file' => $agreementPath
        ]);

        return redirect()->back()->with('success', 'Reseller created successfully.');
    }

    public function update(Request $request, $id)
    {
        $reseller = Reseller::findOrFail($id);
        
        $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($reseller->user_id)],
            'company_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:Active,Inactive',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'agreement_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        $user = $reseller->user;
        $user->username = $request->username;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        $agreementPath = $reseller->agreement_file;
        if ($request->hasFile('agreement_file')) {
            if ($agreementPath) {
                Storage::disk('public')->delete($agreementPath);
            }
            $agreementPath = $request->file('agreement_file')->store('agreements/resellers', 'public');
        }

        $reseller->update([
            'company_name' => $request->company_name,
            'phone' => $request->phone,
            'status' => $request->status,
            'commission_percent' => $request->commission_percent ?? 0,
            'agreement_file' => $agreementPath
        ]);

        return redirect()->back()->with('success', 'Reseller updated successfully.');
    }

    public function destroy($id)
    {
        $reseller = Reseller::findOrFail($id);
        $user = $reseller->user;
        
        if ($reseller->agreement_file) {
            Storage::disk('public')->delete($reseller->agreement_file);
        }

        $reseller->delete();
        if ($user) {
            $user->delete();
        }
        return redirect()->back()->with('success', 'Reseller deleted successfully.');
    }
}
