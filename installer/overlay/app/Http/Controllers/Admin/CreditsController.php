<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;

class CreditsController extends Controller
{
    public function index(): View
    {
        return view('admin.credits.index', [
            'panelName' => (string) config('app.name', 'Pterodactyl'),
            'author' => 'Zerotzy',
            'links' => [
                ['label' => 'Instagram', 'handle' => '@zerotzy.id', 'url' => 'https://instagram.com/zerotzy.id'],
                ['label' => 'GitHub', 'handle' => 'zerotzyid', 'url' => 'https://github.com/zerotzyid'],
                ['label' => 'Website', 'handle' => 'zerowebsite.eu.org', 'url' => 'https://zerowebsite.eu.org'],
            ],
        ]);
    }
}