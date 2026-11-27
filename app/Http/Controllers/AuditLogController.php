<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function activity(Request $request)
    {
        return $this->renderLogView($request, 'All Modules', 'Global Activity Logs');
    }

    public function logins(Request $request)
    {
        $query = LoginLog::with('user');
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('login_time', [
                $request->start_date . ' 00:00:00', 
                $request->end_date . ' 23:59:59'
            ]);
        }

        if ($request->input('export') === 'csv') {
            $filename = "Login_History_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $logsData = $query->orderBy('login_time', 'desc')->get();
            $callback = function() use ($logsData) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Login Time', 'User', 'IP Address', 'Device / Browser', 'Status']);

                foreach ($logsData as $row) {
                    fputcsv($file, [
                        $row->login_time ? $row->login_time->format('Y-m-d H:i:s') : '',
                        $row->user ? $row->user->username : ($row->username ?? 'Unknown'),
                        $row->ip_address,
                        $row->device,
                        $row->status
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }
        
        $logs = $query->orderBy('login_time', 'desc')->paginate(50);
        return view('audit.logins', compact('logs'));
    }

    public function billing(Request $request)
    {
        return $this->renderLogView($request, 'Billing', 'Billing Audit Logs');
    }

    public function customer(Request $request)
    {
        return $this->renderLogView($request, 'Customer', 'Customer Audit Logs');
    }

    public function network(Request $request)
    {
        return $this->renderLogView($request, 'Network', 'Network Audit Logs');
    }

    public function financial(Request $request)
    {
        return $this->renderLogView($request, 'Financial', 'Financial Audit Logs');
    }

    public function roles(Request $request)
    {
        return $this->renderLogView($request, 'Roles', 'Role & Permission Audit Logs');
    }

    public function system(Request $request)
    {
        return $this->renderLogView($request, 'System', 'System Audit Logs');
    }

    private function renderLogView(Request $request, $module, $title)
    {
        $query = AuditLog::with('user');

        if ($module !== 'All Modules') {
            $query->where('module', $module);
        } elseif ($request->filled('module') && $request->module !== 'All') {
            $query->where('module', $request->module);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('username', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00', 
                $request->end_date . ' 23:59:59'
            ]);
        }

        if ($request->input('export') === 'csv') {
            $safeModule = str_replace(' ', '_', $module);
            $filename = "Audit_Logs_{$safeModule}_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $logsData = $query->orderBy('created_at', 'desc')->get();
            $callback = function() use ($logsData) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Date & Time', 'User', 'Module', 'Action', 'Description', 'IP Address']);

                foreach ($logsData as $row) {
                    fputcsv($file, [
                        $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '',
                        $row->user ? $row->user->username : 'System',
                        $row->module,
                        $row->action,
                        $row->description,
                        $row->ip_address
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(50);
        
        return view('audit.index', compact('logs', 'title', 'module'));
    }
}
