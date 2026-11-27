<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    private function getAvailablePrivileges()
    {
        return [
            'Subscribers & KYC' => [
                'view_subscribers' => 'View Subscribers',
                'add_subscribers' => 'Add Subscribers',
                'edit_subscribers' => 'Edit Subscribers',
                'delete_subscribers' => 'Delete Subscribers',
                'manage_customer_kyc' => 'Manage Customer KYC & Documents',
                'renew_subscribers' => 'Renew & Extend Subscribers',
                'sync_mikrotik_subscribers' => 'Sync Subscribers to MikroTik',
            ],
            'Inventory & Network' => [
                'view_devices' => 'View Devices & Network Topology',
                'manage_devices' => 'Add/Edit/Delete Devices',
                'manage_acs_devices' => 'Manage TR-069 ACS Devices',
                'manage_routers' => 'Manage MikroTik Routers',
                'manage_olts' => 'Manage OLTs & PON Ports',
                'manage_firmwares' => 'Manage Firmware & Backups',
            ],
            'Billing & Financial' => [
                'view_billing' => 'View Billing & Invoices',
                'manage_billing' => 'Create/Edit Invoices & Payments',
                'manage_plans' => 'Manage Plans & Packages',
                'manage_expenses' => 'Manage Expenses',
                'manage_accounting' => 'Chart of Accounts & Vouchers',
                'financial_reports' => 'Financial Reports (GST/AGR/P&L)',
            ],
            'Resellers & LCOs' => [
                'manage_resellers' => 'Manage Reseller Accounts',
                'manage_lcos' => 'Manage Local Cable Operators (LCOs)',
            ],
            'Audit & Compliance' => [
                'view_audit_logs' => 'View System Audit Logs',
                'view_login_history' => 'View User Login History',
            ],
            'Support & Communication' => [
                'support_tickets' => 'Manage Support Tickets',
            ],
            'System Administration' => [
                'manage_users' => 'Manage System Users',
                'manage_roles' => 'Manage Roles & Privileges',
                'manage_settings' => 'Manage System Settings',
                'manage_cron_jobs' => 'Manage Cron Jobs & Scheduler',
            ]
        ];
    }

    public function index()
    {
        $roles = Role::where('role_name', '!=', 'admin')->get();
        $availablePrivileges = $this->getAvailablePrivileges();
        
        $flatPrivileges = [];
        foreach ($availablePrivileges as $cat => $privs) {
            foreach ($privs as $k => $v) {
                $flatPrivileges[$k] = $v;
            }
        }
        
        return view('roles.index', compact('roles', 'availablePrivileges', 'flatPrivileges'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'role_name' => 'required|string|max:255|unique:roles,role_name',
            'permissions' => 'nullable|array'
        ]);

        Role::create([
            'role_name' => $validated['role_name'],
            'permissions' => $validated['permissions'] ?? []
        ]);

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        
        if ($role->role_name === 'admin' || $role->role_name === 'Admin') {
            return redirect()->route('roles.index')->with('error', 'Cannot modify the default Admin role.');
        }

        $validated = $request->validate([
            'role_name' => 'required|string|max:255|unique:roles,role_name,'.$id,
            'permissions' => 'nullable|array'
        ]);

        $role->update([
            'role_name' => $validated['role_name'],
            'permissions' => $validated['permissions'] ?? []
        ]);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        
        if ($role->role_name === 'admin' || $role->role_name === 'Admin') {
            return redirect()->route('roles.index')->with('error', 'Cannot delete the default Admin role.');
        }

        // Prevent deletion if users have this role
        if (\App\Models\User::where('role', $role->role_name)->exists()) {
            return redirect()->route('roles.index')->with('error', 'Cannot delete role because users are assigned to it.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }
}
