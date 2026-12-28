<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\OltDiscoveredOnu;
use App\Models\OntRecovery;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class OntRecoveryController extends Controller
{
    public function index(Request $request)
    {
        $query = OntRecovery::with(['subscriber', 'zone', 'olt', 'odb', 'assignee', 'requester'])
            ->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'In Progress' THEN 1 WHEN 'Recovered' THEN 2 ELSE 3 END")
            ->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['Pending', 'In Progress', 'Recovered', 'Cancelled'], true)) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $s = trim((string) $request->q);
            $query->where(function ($q) use ($s) {
                $q->where('customer_name', 'like', "%{$s}%")
                    ->orWhere('customer_phone', 'like', "%{$s}%")
                    ->orWhere('ont_serial', 'like', "%{$s}%")
                    ->orWhere('fat_code', 'like', "%{$s}%");
            });
        }

        $items = $query->paginate(40)->withQueryString();
        $counts = [
            'all'         => OntRecovery::count(),
            'pending'     => OntRecovery::where('status', 'Pending')->count(),
            'in_progress' => OntRecovery::where('status', 'In Progress')->count(),
            'recovered'   => OntRecovery::where('status', 'Recovered')->count(),
        ];

        $subscribers = Subscriber::with(['oltOnus.odb', 'oltOnus.olt', 'zone'])
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'phone', 'address', 'zone_id', 'assigned_engineer_id']);

        $engineers = User::where('is_active', true)
            ->where(function ($q) {
                $q->where('is_admin', false)
                    ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(role)'), ['field engineer', 'installer', 'collection agent'])
                    ->orWhere('is_admin', true);
            })
            ->orderBy('full_name')
            ->orderBy('username')
            ->get(['id', 'username', 'full_name', 'role']);

        return view('ont-recoveries.index', compact('items', 'counts', 'subscribers', 'engineers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subscriber_id'      => 'nullable|exists:subscribers,id',
            'onu_id'             => 'nullable|exists:olt_discovered_onus,id',
            'assigned_to'        => 'nullable|exists:users,id',
            'customer_name'      => 'nullable|string|max:255',
            'customer_phone'     => 'nullable|string|max:40',
            'customer_address'   => 'nullable|string|max:500',
            'ont_serial'         => 'nullable|string|max:64',
            'ont_model'          => 'nullable|string|max:120',
            'recover_ont'        => 'nullable|boolean',
            'recover_adapter'    => 'nullable|boolean',
            'recover_patch_cord' => 'nullable|boolean',
            'recover_router'     => 'nullable|boolean',
            'other_accessories'  => 'nullable|string|max:255',
            'reason'             => 'nullable|string|max:255',
            'notes'              => 'nullable|string|max:1500',
        ]);

        $sub = !empty($data['subscriber_id'])
            ? Subscriber::with(['oltOnus.odb', 'oltOnus.olt'])->find($data['subscriber_id'])
            : null;
        $onu = !empty($data['onu_id'])
            ? OltDiscoveredOnu::with(['olt', 'odb'])->find($data['onu_id'])
            : $sub?->oltOnus?->first();

        $custName = trim((string) ($data['customer_name'] ?? '')) ?: ($sub?->full_name ?: ($sub?->username ?: 'Customer'));
        if ($custName === 'Customer' && !$sub && empty($data['ont_serial'])) {
            return back()->withErrors(['subscriber_id' => 'Please choose a subscriber or enter customer details.'])->withInput();
        }

        $recovery = OntRecovery::create([
            'subscriber_id'      => $sub?->id,
            'onu_id'             => $onu?->id,
            'olt_id'             => $onu?->olt_id,
            'odb_id'             => $onu?->odb_id,
            'zone_id'            => $onu?->zone_id ?: ($sub?->zone_id ?: $onu?->olt?->zone_id),
            'assigned_to'        => $data['assigned_to'] ?: ($sub?->assigned_engineer_id ?: User::whereRaw('LOWER(role) = ?', ['field engineer'])->where('is_active', true)->value('id')),
            'requested_by'       => auth()->id(),
            'customer_name'      => $custName,
            'customer_phone'     => trim((string) ($data['customer_phone'] ?? '')) ?: $sub?->phone,
            'customer_address'   => trim((string) ($data['customer_address'] ?? '')) ?: $sub?->address,
            'ont_serial'         => trim((string) ($data['ont_serial'] ?? '')) ?: $onu?->serial_number,
            'ont_model'          => trim((string) ($data['ont_model'] ?? '')) ?: $onu?->onu_model,
            'pon_port'           => $onu?->pon_port,
            'fat_code'           => $onu?->odb?->name,
            'fat_port'           => $onu?->odb_port,
            'recover_ont'        => $request->boolean('recover_ont', true),
            'recover_adapter'    => $request->boolean('recover_adapter', true),
            'recover_patch_cord' => $request->boolean('recover_patch_cord', true),
            'recover_router'     => $request->boolean('recover_router', false),
            'other_accessories'  => !empty($data['other_accessories']) ? trim((string) $data['other_accessories']) : null,
            'reason'             => !empty($data['reason']) ? trim((string) $data['reason']) : 'Disconnected / Equipment Recovery',
            'notes'              => !empty($data['notes']) ? trim((string) $data['notes']) : null,
            'status'             => 'Pending',
            'requested_at'       => now(),
        ]);

        AuditLog::log('ODN', 'ONT Recovery Requested', "Requested ONT recovery #{$recovery->id} for {$recovery->customer_name} ({$recovery->ont_serial})");

        try {
            if (class_exists(NotificationService::class)) {
                $items = implode(', ', $recovery->requestedItemsList());
                $msg = "📦 *ONT Recovery Request #{$recovery->id}*\n"
                    . "*Customer:* {$recovery->customer_name}" . ($recovery->customer_phone ? " ({$recovery->customer_phone})" : '') . "\n"
                    . "*Address:* " . ($recovery->customer_address ?: '—') . "\n"
                    . "*ONT Serial:* " . ($recovery->ont_serial ?: '—') . "\n"
                    . "*Collect:* {$items}";
                app(NotificationService::class)->sendEvent('olt_alert', $msg);
            }
        } catch (\Throwable $e) {}

        return back()->with('success', "ONT Recovery request #{$recovery->id} sent to Engineer App.");
    }

    public function cancel(OntRecovery $ontRecovery)
    {
        if ($ontRecovery->status === 'Recovered') {
            return back()->with('error', 'Already recovered — cannot cancel.');
        }
        $ontRecovery->update(['status' => 'Cancelled']);
        AuditLog::log('ODN', 'ONT Recovery Cancelled', "Cancelled ONT recovery #{$ontRecovery->id} for {$ontRecovery->customer_name}");
        return back()->with('success', "ONT Recovery #{$ontRecovery->id} cancelled.");
    }
}
