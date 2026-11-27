<?php

namespace App\Http\Controllers;

use App\Models\Ticket;

use Illuminate\Http\Request;

class TicketController extends Controller{

    public function index()
    {
        $items = Ticket::with('subscriber')->orderBy('id', 'desc')->paginate(50);
        $subscribers = \App\Models\Subscriber::all();
        return view('tickets.index', compact('items', 'subscribers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'subject' => 'required|string|max:255',
            'priority' => 'required|in:Low,Medium,High',
            'description' => 'required|string',
        ]);

        Ticket::create([
            'subscriber_id' => $request->subscriber_id,
            'subject' => $request->subject,
            'description' => $request->description,
            'priority' => $request->priority,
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
        
        $request->validate([
            'status' => 'sometimes|in:Open,Pending,Resolved,Closed',
            'priority' => 'sometimes|in:Low,Medium,High',
        ]);

        if ($request->has('status')) $ticket->status = $request->status;
        if ($request->has('priority')) $ticket->priority = $request->priority;
        
        $ticket->save();

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Ticket updated successfully.');
    }

    public function reply(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        
        $request->validate([
            'comment' => 'required|string',
        ]);

        $ticket->comments()->create([
            'user_id' => auth()->id(),
            'comment' => $request->comment,
        ]);

        // Automatically update status if it was closed
        if ($ticket->status == 'Closed') {
            $ticket->status = 'Open';
            $ticket->save();
        }

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Reply added successfully.');
    }
}
