<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalTicketController extends Controller
{
    public function index()
    {
        $subscriber = Auth::guard('subscriber')->user();
        $tickets = Ticket::with(['comments.user'])
            ->where('subscriber_id', $subscriber->id)
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('portal.support.index', compact('subscriber', 'tickets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:Low,Medium,High',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240'
        ]);

        $subscriber = Auth::guard('subscriber')->user();
        $description = $request->description;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/tickets'), $filename);
            $attachmentUrl = asset('uploads/tickets/' . $filename);
            $description .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        $ticket = Ticket::create([
            'subscriber_id' => $subscriber->id,
            'subject' => $request->subject,
            'description' => $description,
            'status' => 'Open',
            'priority' => $request->priority
        ]);

        try {
            $message = "🎫 *New Support Ticket*\n\n"
                     . "*Customer:* {$subscriber->full_name} ({$subscriber->username})\n"
                     . "*Ticket ID:* #{$ticket->id}\n"
                     . "*Priority:* {$ticket->priority}\n"
                     . "*Subject:* {$ticket->subject}\n\n"
                     . "_{$ticket->description}_";

            $notificationService = app(\App\Services\NotificationService::class);
            $notificationService->sendEvent('new_ticket', $message);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send ticket notification: ' . $e->getMessage());
        }

        return redirect()->route('portal.support')->with('success', 'Support ticket created successfully.');
    }

    public function storeAjax(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:Low,Medium,High',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240'
        ]);

        $subscriber = Auth::guard('subscriber')->user();
        $description = $request->description;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/tickets'), $filename);
            $attachmentUrl = asset('uploads/tickets/' . $filename);
            $description .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        $ticket = Ticket::create([
            'subscriber_id' => $subscriber->id,
            'subject' => $request->subject,
            'description' => $description,
            'status' => 'Open',
            'priority' => $request->priority
        ]);

        try {
            $message = "🎫 *New Support Ticket*\n\n"
                     . "*Customer:* {$subscriber->full_name} ({$subscriber->username})\n"
                     . "*Ticket ID:* #{$ticket->id}\n"
                     . "*Priority:* {$ticket->priority}\n"
                     . "*Subject:* {$ticket->subject}\n\n"
                     . "_{$ticket->description}_";

            $notificationService = app(\App\Services\NotificationService::class);
            $notificationService->sendEvent('new_ticket', $message);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send ticket notification: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'description' => $ticket->description,
                'created_at_human' => $ticket->created_at->diffForHumans(),
                'created_at_time' => $ticket->created_at->format('g:i A'),
                'updated_at_timestamp' => $ticket->updated_at->timestamp,
            ]
        ]);
    }

    public function show($id)
    {
        $subscriber = Auth::guard('subscriber')->user();
        $ticket = Ticket::where('subscriber_id', $subscriber->id)->where('id', $id)->firstOrFail();
        
        return view('portal.support.show', compact('subscriber', 'ticket'));
    }

    public function getMessages($id)
    {
        $subscriber = Auth::guard('subscriber')->user();
        $ticket = Ticket::with(['comments.user'])
            ->where('subscriber_id', $subscriber->id)
            ->where('id', $id)
            ->firstOrFail();

        $messages = [];

        // Initial ticket description as opening message
        $messages[] = [
            'id' => 'orig_' . $ticket->id,
            'is_staff' => false,
            'sender_name' => 'You (' . ($subscriber->full_name ?? $subscriber->username) . ')',
            'avatar_letter' => strtoupper(substr($subscriber->username, 0, 1)),
            'comment' => $ticket->description,
            'time' => $ticket->created_at->format('g:i A'),
            'date_chip' => $ticket->created_at->format('M d, Y'),
            'created_at' => $ticket->created_at->toIso8601String(),
            'is_initial' => true
        ];

        foreach ($ticket->comments as $comment) {
            $isStaff = !is_null($comment->user_id);
            $messages[] = [
                'id' => $comment->id,
                'is_staff' => $isStaff,
                'sender_name' => $isStaff ? ($comment->user->name ?? 'Support Staff') : 'You',
                'avatar_letter' => $isStaff ? 'S' : strtoupper(substr($subscriber->username, 0, 1)),
                'comment' => $comment->comment,
                'time' => $comment->created_at->format('g:i A'),
                'date_chip' => $comment->created_at->format('M d, Y'),
                'created_at' => $comment->created_at->toIso8601String(),
                'is_initial' => false
            ];
        }

        return response()->json([
            'success' => true,
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'created_at_formatted' => $ticket->created_at->format('M d, Y g:i A'),
            ],
            'messages' => $messages
        ]);
    }

    public function reply(Request $request, $id)
    {
        $request->validate([
            'comment' => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240'
        ]);

        $subscriber = Auth::guard('subscriber')->user();
        $ticket = Ticket::where('subscriber_id', $subscriber->id)->where('id', $id)->firstOrFail();
        $commentText = $request->comment;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/tickets'), $filename);
            $attachmentUrl = asset('uploads/tickets/' . $filename);
            $commentText .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => null, // null means it's from the subscriber
            'comment' => $commentText
        ]);

        return redirect()->route('portal.support.show', $ticket->id)->with('success', 'Reply added.');
    }

    public function replyAjax(Request $request, $id)
    {
        $request->validate([
            'comment' => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240'
        ]);

        $subscriber = Auth::guard('subscriber')->user();
        $ticket = Ticket::where('subscriber_id', $subscriber->id)->where('id', $id)->firstOrFail();

        if ($ticket->status == 'Closed') {
            return response()->json(['success' => false, 'message' => 'This ticket is closed.'], 422);
        }

        $commentText = $request->comment;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/tickets'), $filename);
            $attachmentUrl = asset('uploads/tickets/' . $filename);
            $commentText .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => null, // subscriber
            'comment' => $commentText
        ]);

        $ticket->touch(); // Update updated_at timestamp

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $comment->id,
                'is_staff' => false,
                'sender_name' => 'You',
                'avatar_letter' => strtoupper(substr($subscriber->username, 0, 1)),
                'comment' => $comment->comment,
                'time' => $comment->created_at->format('g:i A'),
                'date_chip' => $comment->created_at->format('M d, Y'),
                'created_at' => $comment->created_at->toIso8601String(),
                'is_initial' => false
            ]
        ]);
    }
}
