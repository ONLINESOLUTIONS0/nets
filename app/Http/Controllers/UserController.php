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
        $users = User::all();
        $roles = Role::all();
        return view('users.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
        ]);

        User::create([
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_admin' => ($validated['role'] === 'admin' || $validated['role'] === 'Admin') ? 1 : 0
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users,username,'.$id,
            'password' => 'nullable|string|min:6',
            'role' => 'required|string',
        ]);

        $user->username = $validated['username'];
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        
        // Prevent removing admin role from the default admin user (assuming id 1 or username admin)
        if ($user->id === 1 && $validated['role'] !== 'admin') {
            return redirect()->route('users.index')->with('error', 'Cannot change role of the primary admin user.');
        }

        $user->role = $validated['role'];
        $user->is_admin = ($validated['role'] === 'admin' || $validated['role'] === 'Admin') ? 1 : 0;
        $user->save();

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
