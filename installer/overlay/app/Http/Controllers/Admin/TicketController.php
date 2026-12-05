<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Ticket;
use Pterodactyl\Models\TicketReply;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $tickets = Ticket::query()
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->with('user')
            ->withCount('replies')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json($tickets);
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        return response()->json(['data' => $ticket->load('replies.user', 'user')]);
    }

    public function reply(Request $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validate(['body' => 'required|string|max:8000']);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'is_staff' => true,
            'body' => $data['body'],
        ]);

        $ticket->update(['status' => 'answered', 'last_reply_at' => now()]);

        try {
            app(\Pterodactyl\Services\Telegram\TelegramService::class)->notify((int) $ticket->user_id, 'ticket_reply', [
                'ticket' => $ticket->id,
            ]);
        } catch (\Throwable $e) {
            // ignore
        }

        return response()->json(['data' => $reply], 201);
    }

    public function close(Request $request, Ticket $ticket): JsonResponse
    {
        $ticket->update(['status' => 'closed']);

        return response()->json(['data' => $ticket]);
    }
}