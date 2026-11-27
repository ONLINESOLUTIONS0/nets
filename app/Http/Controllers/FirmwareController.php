<?php

namespace App\Http\Controllers;

use App\Models\Firmware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FirmwareController extends Controller
{
    public function index()
    {
        $firmwares = Firmware::latest()->get();
        return view('firmwares.index', compact('firmwares'));
    }

    public function create()
    {
        return view('firmwares.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'version' => 'required|string|max:255',
            'firmware_file' => 'required|file',
        ]);

        $file = $request->file('firmware_file');
        
        // Ensure standard naming to avoid issues
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('public/firmwares', $filename);
        
        $url = asset('storage/firmwares/' . $filename);
        $md5 = md5_file($file->getRealPath());

        Firmware::create([
            'vendor' => $request->input('vendor'),
            'model' => $request->input('model'),
            'version' => $request->input('version'),
            'filename' => $filename,
            'url' => $url,
            'md5' => $md5,
        ]);

        return redirect()->route('firmwares.index')->with('success', 'Firmware uploaded successfully!');
    }

    public function destroy(Firmware $firmware)
    {
        Storage::delete('public/firmwares/' . $firmware->filename);
        $firmware->delete();
        
        return redirect()->route('firmwares.index')->with('success', 'Firmware deleted successfully!');
    }
}
