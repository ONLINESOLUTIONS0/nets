<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with('subscriber')->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['Open', 'Pending', 'Resolved', 'Closed'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority') && in_array($request->priority, ['Low', 'Medium', 'High'], true)) {
            $query->where('priority', $request->priority);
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

        $subscribers = Subscriber::select('id', 'full_name', 'username', 'pppoe_username', 'phone')
            ->orderBy('full_name')
            ->get();

        return view('tickets.index', compact('items', 'subscribers', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'subject' => 'required|string|max:255',
            'priority' => 'required|in:Low,Medium,High',
            'description' => 'required|string',
        ]);

        Ticket::create([
            'subscriber_id' => $validated['subscriber_id'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => 'Open',
        ]);

        return redirect()->route('tickets.index')->with('success', 'Ticket created successfully.');
    }

    public function show($id)
    {
        $ticket = Ticket::with(['subscriber', 'comments.user'])->findOrFail($id);
        return view('tickets.show', compact('ticket'));
    }

    public function update(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:Open,Pending,Resolved,Closed',
            'priority' => 'sometimes|in:Low,Medium,High',
        ]);

        if (isset($validated['status'])) {
            $ticket->status = $validated['status'];
        }
        if (isset($validated['priority'])) {
            $ticket->priority = $validated['priority'];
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
