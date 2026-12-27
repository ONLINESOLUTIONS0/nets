<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['zones', 'olts.zone'])->get();
        $roles = Role::all();
        $zones = \App\Models\OltZone::orderBy('district')->orderBy('name')->get();
        $olts = \App\Models\Olt::with('zone')->orderBy('name')->get();
        return view('users.index', compact('users', 'roles', 'zones', 'olts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'full_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'employee_code' => 'nullable|string|max:40',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
            'is_active' => 'nullable|boolean',
            'zones' => 'nullable|array',
            'zones.*' => 'exists:olt_zones,id',
            'olts' => 'nullable|array',
            'olts.*' => 'exists:olts,id',
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'full_name' => $validated['full_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'employee_code' => $validated['employee_code'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_admin' => (strtolower($validated['role']) === 'admin') ? 1 : 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $user->zones()->sync($validated['zones'] ?? []);
        $user->olts()->sync($validated['olts'] ?? []);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users,username,'.$id,
            'full_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'employee_code' => 'nullable|string|max:40',
            'password' => 'nullable|string|min:6',
            'role' => 'required|string',
            'is_active' => 'nullable|boolean',
            'zones' => 'nullable|array',
            'zones.*' => 'exists:olt_zones,id',
            'olts' => 'nullable|array',
            'olts.*' => 'exists:olts,id',
        ]);

        $user->username = $validated['username'];
        $user->full_name = $validated['full_name'] ?? null;
        $user->phone = $validated['phone'] ?? null;
        $user->employee_code = $validated['employee_code'] ?? null;
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        
        // Prevent removing admin role from the default admin user (assuming id 1 or username admin)
        if ($user->id === 1 && strtolower($validated['role']) !== 'admin') {
            return redirect()->route('users.index')->with('error', 'Cannot change role of the primary admin user.');
        }

        $user->role = $validated['role'];
        $user->is_admin = (strtolower($validated['role']) === 'admin') ? 1 : 0;
        $user->is_active = $user->id === 1 ? true : $request->boolean('is_active', true);
        $user->save();

        if ($request->has('zones_submitted')) {
            $user->zones()->sync($validated['zones'] ?? []);
        } elseif (isset($validated['zones'])) {
            $user->zones()->sync($validated['zones']);
        }

        if ($request->has('olts_submitted')) {
            $user->olts()->sync($validated['olts'] ?? []);
        } elseif (isset($validated['olts'])) {
            $user->olts()->sync($validated['olts']);
        }

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->id === 1 || $user->username === 'admin') {
            return redirect()->route('users.index')->with('error', 'Cannot delete the primary admin user.');
        }

        // Prevent self-deletion
        if (auth()->id() === $user->id) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
