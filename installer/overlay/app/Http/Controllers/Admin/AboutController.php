<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;

class AboutController extends Controller
{
    /**
     * Render the admin about page.
     */
    public function index(): View
    {
        return view('admin.about.index', [
            'panelName' => config('app.name'),
        ]);
    }
}