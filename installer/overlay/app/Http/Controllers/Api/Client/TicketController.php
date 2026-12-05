<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Ticket;
use Pterodactyl\Models\TicketReply;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = Ticket::where('user_id', $user->id)
            ->withCount('replies')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $tickets]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|max:120',
            'category' => 'required|string|in:' . implode(',', Ticket::CATEGORIES),
            'priority' => 'nullable|string|in:' . implode(',', Ticket::PRIORITIES),
            'body' => 'required|string|max:8000',
        ]);

        $user = $request->user();

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'is_staff' => false,
            'body' => $data['body'],
        ]);

        $ticket->update(['last_reply_at' => now()]);

        return response()->json(['data' => $ticket->load('replies')], 201);
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);

        return response()->json(['data' => $ticket->load('replies.user')]);
    }

    public function reply(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);

        if ($ticket->status === 'closed') {
            return response()->json(['error' => 'Ticket sudah ditutup.'], 422);
        }

        $data = $request->validate(['body' => 'required|string|max:8000']);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'is_staff' => false,
            'body' => $data['body'],
        ]);

        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        return response()->json(['data' => $reply], 201);
    }

    public function close(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);

        $ticket->update(['status' => 'closed']);

        return response()->json(['data' => $ticket]);
    }

    protected function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
    }
}