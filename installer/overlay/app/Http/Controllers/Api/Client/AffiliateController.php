<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Affiliate\AffiliateService;

class AffiliateController extends Controller
{
    public function __construct(private AffiliateService $affiliate)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'stats' => $this->affiliate->statsFor($user),
                'history' => $this->affiliate->historyFor($user),
            ],
        ]);
    }

    public function payout(Request $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->affiliate->payout($user);

        if ($result['paid'] <= 0) {
            return response()->json([
                'message' => 'Komisi belum mencukupi minimum payout.',
                'balance' => $result['balance'],
            ], 422);
        }

        return response()->json([
            'message' => 'Komisi ditambahkan ke saldo.',
            'paid' => $result['paid'],
            'balance' => $result['balance'],
        ]);
    }
}