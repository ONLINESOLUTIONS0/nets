<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MikrotikRouter;
use App\Models\RouterBackup;
use App\Services\MikrotikService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class RouterBackupController extends Controller
{
    public function index()
    {
        $routers = MikrotikRouter::all();
        $backups = RouterBackup::with('router')->latest()->get();
        
        return view('settings.configurations', compact('routers', 'backups'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'mikrotik_router_id' => 'required|exists:mikrotik_routers,id'
        ]);

        $router = MikrotikRouter::findOrFail($request->mikrotik_router_id);
        $mikrotikService = new MikrotikService($router);

        $filePath = $mikrotikService->backupConfiguration($router);

        if ($filePath) {
            RouterBackup::create([
                'mikrotik_router_id' => $router->id,
                'router_name' => $router->name,
                'router_ip' => $router->ip_address,
                'file_path' => $filePath,
            ]);

            return redirect()->back()->with('success', "Configuration backup created for {$router->name}.");
        }

        $reason = $mikrotikService->getLastError() ?: 'Failed to generate backup from router. Please ensure the router is online and accessible.';
        return redirect()->back()->with('error', $reason);
    }

    public function preview($id)
    {
        $backup = RouterBackup::findOrFail($id);
        $path = public_path($backup->file_path);

        if (!File::exists($path)) {
            return response()->json(['success' => false, 'message' => 'Backup file not found on the server.'], 404);
        }

        return response()->json([
            'success' => true,
            'filename' => basename($path),
            'router_name' => $backup->router_name,
            'content' => File::get($path),
        ]);
    }

    public function download($id)
    {
        $backup = RouterBackup::findOrFail($id);
        $path = public_path($backup->file_path);

        if (File::exists($path)) {
            return response()->download($path);
        }

        return redirect()->back()->with('error', 'Backup file not found on the server.');
    }

    public function destroy($id)
    {
        $backup = RouterBackup::findOrFail($id);
        $path = public_path($backup->file_path);

        if (File::exists($path)) {
            File::delete($path);
        }

        $backup->delete();

        return redirect()->back()->with('success', 'Backup deleted successfully.');
    }
}
