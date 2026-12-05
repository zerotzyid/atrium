<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\TelegramSubscription;

class TelegramController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sub = TelegramSubscription::where('user_id', $request->user()->id)->first();

        return response()->json([
            'data' => [
                'chat_id' => $sub->chat_id ?? null,
                'events' => $sub->events ?? [],
                'available_events' => config('telegram.events'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'chat_id' => 'required|string|max:64',
            'events' => 'required|array',
            'events.*' => 'string',
        ]);

        $events = array_values(array_intersect($data['events'], config('telegram.events')));

        TelegramSubscription::updateOrCreate(
            ['user_id' => $request->user()->id, 'chat_id' => $data['chat_id']],
            ['events' => $events]
        );

        return response()->json(['data' => ['chat_id' => $data['chat_id'], 'events' => $events]]);
    }
}