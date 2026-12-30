<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdvertisementController extends Controller
{
    public function index(Request $request)
    {
        $settings = \App\Models\Setting::where('group', 'ui_theme')->pluck('value', 'key')->toArray();
        $customerTheme = \App\Services\MobileAppThemeService::getTheme('customer');
        $engineerTheme = \App\Services\MobileAppThemeService::getTheme('engineer');
        $appThemePresets = \App\Services\MobileAppThemeService::presets();
        $advertisements = Advertisement::orderBy('sort_order', 'asc')->orderBy('id', 'desc')->get();
        $activeTab = 'ads';
        $activeSubApp = strtolower(trim((string) $request->query('app', 'customer')));
        if (!in_array($activeSubApp, ['customer', 'engineer'], true)) {
            $activeSubApp = 'customer';
        }

        return view('settings.ui_themes', compact(
            'settings',
            'customerTheme',
            'engineerTheme',
            'appThemePresets',
            'advertisements',
            'activeTab',
            'activeSubApp'
        ));
    }

    private function redirectToAdsManager(Request $request, string $message)
    {
        $dest = trim((string) $request->input('redirect_to', ''));
        if ($dest === 'ui_themes') {
            return redirect()->route('settings.ui-themes', ['tab' => 'ads'])->with('success', $message);
        }
        return redirect()->route('advertisements.index')->with('success', $message);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'target_url' => 'nullable|string|max:500',
            'position' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0|max:9999',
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
            'sort_order' => (int) ($request->sort_order ?? 0),
        ]);

        return $this->redirectToAdsManager($request, 'Advertisement banner uploaded successfully.');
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
            'sort_order' => 'nullable|integer|min:0|max:9999',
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
        $ad->sort_order = (int) ($request->sort_order ?? 0);
        $ad->save();

        return $this->redirectToAdsManager($request, 'Advertisement updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $ad = Advertisement::findOrFail($id);
        if ($ad->image_path && File::exists(public_path($ad->image_path))) {
            File::delete(public_path($ad->image_path));
        }
        $ad->delete();

        return $this->redirectToAdsManager($request, 'Advertisement deleted successfully.');
    }

    public function toggleStatus(Request $request, $id)
    {
        $ad = Advertisement::findOrFail($id);
        $ad->is_active = !$ad->is_active;
        $ad->save();

        return $this->redirectToAdsManager($request, 'Advertisement status updated.');
    }
}
