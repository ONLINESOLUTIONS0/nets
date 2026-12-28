<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with(['subscriber', 'assignee', 'zone'])->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['Open', 'Pending', 'Resolved', 'Closed'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority') && in_array($request->priority, ['Low', 'Medium', 'High'], true)) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('category') && in_array($request->category, ['complaint', 'installation', 'los', 'shifting', 'disconnection'], true)) {
            $query->where('category', $request->category);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', (int) $request->assigned_to);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $numericId = ltrim($search, '#0');
            $query->where(function ($q) use ($search, $numericId) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('subscriber', function ($sq) use ($search) {
                      $sq->where('full_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('pppoe_username', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
                if ($numericId !== '' && ctype_digit($numericId)) {
                    $q->orWhere('id', (int) $numericId);
                }
            });
        }

        $items = $query->paginate(50)->withQueryString();

        $counts = [
            'all' => Ticket::count(),
            'open' => Ticket::where('status', 'Open')->count(),
            'pending' => Ticket::where('status', 'Pending')->count(),
            'resolved' => Ticket::where('status', 'Resolved')->count(),
            'closed' => Ticket::where('status', 'Closed')->count(),
            'high' => Ticket::where('priority', 'High')->whereNotIn('status', ['Resolved', 'Closed'])->count(),
        ];

        $subscribers = Subscriber::select('id', 'full_name', 'username', 'pppoe_username', 'phone', 'zone_id')
            ->orderBy('full_name')
            ->get();

        $engineers = \App\Models\User::where('is_active', true)->orderBy('username')->get();

        return view('tickets.index', compact('items', 'subscribers', 'counts', 'engineers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'subject' => 'required|string|max:255',
            'priority' => 'required|in:Low,Medium,High',
            'category' => 'nullable|in:complaint,installation,los,shifting,disconnection',
            'assigned_to' => 'nullable|exists:users,id',
            'description' => 'required|string',
        ]);

        $sub = Subscriber::find($validated['subscriber_id']);
        $zoneId = $sub?->zone_id;
        $assignedTo = $validated['assigned_to'] ?? $sub?->assigned_engineer_id;

        Ticket::create([
            'subscriber_id' => $validated['subscriber_id'],
            'assigned_to' => $assignedTo,
            'zone_id' => $zoneId,
            'category' => $validated['category'] ?? 'complaint',
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => 'Open',
            'happy_code' => (string) random_int(100000, 999999),
        ]);

        return redirect()->route('tickets.index')->with('success', 'Ticket created successfully.');
    }

    public function show($id)
    {
        $ticket = Ticket::with(['subscriber', 'assignee', 'zone', 'comments.user'])->findOrFail($id);
        $engineers = \App\Models\User::where('is_active', true)->orderBy('username')->get();
        return view('tickets.show', compact('ticket', 'engineers'));
    }

    public function update(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:Open,Pending,Resolved,Closed',
            'priority' => 'sometimes|in:Low,Medium,High',
            'category' => 'sometimes|in:complaint,installation,los,shifting,disconnection',
            'assigned_to' => 'nullable|exists:users,id',
            'closure_notes' => 'nullable|string',
        ]);

        if (isset($validated['status'])) {
            if (in_array($validated['status'], ['Resolved', 'Closed'], true)) {
                $ticket->loadMissing('subscriber');
                $faultSvc = app(\App\Services\OntFaultTicketService::class);
                if ($ticket->subscriber && $faultSvc->isAutoFaultTicket($ticket)) {
                    $health = $faultSvc->evaluateSubscriberOntHealth($ticket->subscriber, true);
                    if (!$health['healthy']) {
                        return back()->withErrors(['status' => $health['reason']])->withInput();
                    }
                }
            }
            $ticket->status = $validated['status'];
            if (in_array($validated['status'], ['Resolved', 'Closed'], true) && !$ticket->closed_at) {
                $ticket->closed_at = now();
            }
        }
        if (isset($validated['priority'])) {
            $ticket->priority = $validated['priority'];
        }
        if (isset($validated['category'])) {
            $ticket->category = $validated['category'];
        }
        if (array_key_exists('assigned_to', $validated)) {
            $ticket->assigned_to = $validated['assigned_to'];
        }
        if (array_key_exists('closure_notes', $validated)) {
            $ticket->closure_notes = $validated['closure_notes'];
        }

        $ticket->save();

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Ticket updated successfully.');
    }

    public function reply(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);

        $validated = $request->validate([
            'comment' => 'required|string',
        ]);

        $ticket->comments()->create([
            'user_id' => auth()->id(),
            'comment' => $validated['comment'],
        ]);

        if ($ticket->status === 'Closed') {
            $ticket->status = 'Open';
            $ticket->save();
        }

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Reply added successfully.');
    }

    public function destroy($id)
    {
        $ticket = Ticket::findOrFail($id);
        $ticket->comments()->delete();
        $ticket->delete();

        return redirect()->route('tickets.index')->with('success', 'Ticket deleted successfully.');
    }
}
