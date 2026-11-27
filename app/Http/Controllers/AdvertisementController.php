<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdvertisementController extends Controller
{
    public function index()
    {
        $advertisements = Advertisement::orderBy('sort_order', 'asc')->orderBy('id', 'desc')->paginate(15);
        return view('advertisements.index', compact('advertisements'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'target_url' => 'nullable|string|max:500',
            'position' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'ad_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/ads');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $imagePath = 'uploads/ads/' . $filename;
        }

        Advertisement::create([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image_path' => $imagePath,
            'target_url' => $request->target_url,
            'position' => $request->position ?? 'dashboard',
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return redirect()->route('advertisements.index')->with('success', 'Advertisement banner uploaded successfully.');
    }

    public function update(Request $request, $id)
    {
        $ad = Advertisement::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'target_url' => 'nullable|string|max:500',
            'position' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($ad->image_path && File::exists(public_path($ad->image_path))) {
                File::delete(public_path($ad->image_path));
            }

            $file = $request->file('image');
            $filename = 'ad_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/ads');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $ad->image_path = 'uploads/ads/' . $filename;
        }

        $ad->title = $request->title;
        $ad->subtitle = $request->subtitle;
        $ad->target_url = $request->target_url;
        $ad->position = $request->position ?? 'dashboard';
        $ad->is_active = $request->has('is_active') ? (bool)$request->is_active : false;
        $ad->sort_order = $request->sort_order ?? 0;
        $ad->save();

        return redirect()->route('advertisements.index')->with('success', 'Advertisement updated successfully.');
    }

    public function destroy($id)
    {
        $ad = Advertisement::findOrFail($id);
        if ($ad->image_path && File::exists(public_path($ad->image_path))) {
            File::delete(public_path($ad->image_path));
        }
        $ad->delete();

        return redirect()->route('advertisements.index')->with('success', 'Advertisement deleted successfully.');
    }

    public function toggleStatus($id)
    {
        $ad = Advertisement::findOrFail($id);
        $ad->is_active = !$ad->is_active;
        $ad->save();

        return redirect()->route('advertisements.index')->with('success', 'Advertisement status updated.');
    }
}
