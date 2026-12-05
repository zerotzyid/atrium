<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\BillingInvoice;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Helpers\SoftwareVersionService;

class BaseController extends Controller
{
    /**
     * BaseController constructor.
     */
    public function __construct(private SoftwareVersionService $version)
    {
    }

    /**
     * Return the admin index view with real dashboard data.
     */
    public function index(): View
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();

        $revenueMonth = (int) BillingInvoice::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', $monthStart)
            ->sum('amount');

        $pendingInvoices = (int) BillingInvoice::query()->where('status', 'pending')->count();
        $activeUsers = (int) User::query()->count();
        $activeServers = (int) Server::query()->where('status', '<>', Server::STATUS_SUSPENDED)->count();

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $total = (int) BillingInvoice::query()
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$d->copy()->startOfDay(), $d->copy()->endOfDay()])
                ->sum('amount');
            $days[] = ['label' => $d->format('D'), 'total' => $total];
        }
        $maxDay = 1;
        foreach ($days as $day) {
            $maxDay = max($maxDay, (int) $day['total']);
        }
        foreach ($days as &$day) {
            $day['percent'] = max(4, (int) round(((int) $day['total'] / $maxDay) * 100));
        }
        unset($day);

        $nodes = Node::query()->withCount('servers')->orderBy('name')->get()->map(function (Node $node) {
            $memory = (int) $node->memory;
            $disk = (int) $node->disk;
            return [
                'name' => $node->name,
                'servers' => (int) $node->servers_count,
                'memory_percent' => $memory > 0 ? min(100, (int) round(($node->sum_memory / $memory) * 100)) : 0,
                'disk_percent' => $disk > 0 ? min(100, (int) round(($node->sum_disk / $disk) * 100)) : 0,
            ];
        });

        $queue = BillingInvoice::query()
            ->with('user')
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.index', [
            'version' => $this->version,
            'revenueMonth' => $revenueMonth,
            'pendingInvoices' => $pendingInvoices,
            'activeUsers' => $activeUsers,
            'activeServers' => $activeServers,
            'days' => $days,
            'maxDay' => $maxDay,
            'nodes' => $nodes,
            'queue' => $queue,
        ]);
    }
}