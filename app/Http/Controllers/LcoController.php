<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lco;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LcoController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->role === 'reseller') {
            $lcos = Lco::with(['user', 'reseller'])->where('reseller_id', $user->id)->get();
        } else {
            $lcos = Lco::with(['user', 'reseller'])->get();
        }
        
        return view('lcos.index', compact('lcos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:6',
            'company_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'coverage_area' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'agreement_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        $user = User::create([
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role' => 'lco',
            'is_admin' => false
        ]);

        $reseller_id = Auth::user()->role === 'reseller' ? Auth::id() : null;

        $agreementPath = null;
        if ($request->hasFile('agreement_file')) {
            $agreementPath = $request->file('agreement_file')->store('agreements/lcos', 'public');
        }

        Lco::create([
            'user_id' => $user->id,
            'reseller_id' => $reseller_id,
            'company_name' => $request->company_name,
            'coverage_area' => $request->coverage_area,
            'phone' => $request->phone,
            'status' => $request->status,
            'commission_percent' => $request->commission_percent ?? 0,
            'agreement_file' => $agreementPath
        ]);

        return redirect()->route('lcos.index')->with('success', 'LCO created successfully.');
    }

    public function update(Request $request, $id)
    {
        $lco = Lco::findOrFail($id);
        
        $user = Auth::user();
        if ($user->role === 'reseller' && $lco->reseller_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($lco->user_id)],
            'company_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'coverage_area' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'agreement_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        $lcoUser = User::findOrFail($lco->user_id);
        $lcoUser->username = $request->username;
        if ($request->filled('password')) {
            $lcoUser->password = Hash::make($request->password);
        }
        $lcoUser->save();

        $agreementPath = $lco->agreement_file;
        if ($request->hasFile('agreement_file')) {
            if ($agreementPath) {
                Storage::disk('public')->delete($agreementPath);
            }
            $agreementPath = $request->file('agreement_file')->store('agreements/lcos', 'public');
        }

        $lco->update([
            'company_name' => $request->company_name,
            'coverage_area' => $request->coverage_area,
            'phone' => $request->phone,
            'status' => $request->status,
            'commission_percent' => $request->commission_percent ?? 0,
            'agreement_file' => $agreementPath
        ]);

        return redirect()->route('lcos.index')->with('success', 'LCO updated successfully.');
    }

    public function destroy($id)
    {
        $lco = Lco::findOrFail($id);
        
        $user = Auth::user();
        if ($user->role === 'reseller' && $lco->reseller_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        $lcoUser = User::find($lco->user_id);
        
        if ($lco->agreement_file) {
            Storage::disk('public')->delete($lco->agreement_file);
        }

        $lco->delete();
        if ($lcoUser) {
            $lcoUser->delete();
        }

        return redirect()->route('lcos.index')->with('success', 'LCO deleted successfully.');
    }
}
