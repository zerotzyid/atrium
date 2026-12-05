<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Plugin;
use Pterodactyl\Services\Plugin\PluginService;

class PluginController extends Controller
{
    public function __construct(private PluginService $plugins)
    {
    }

    public function index(): View
    {
        return view('admin.plugin.index', [
            'plugins' => Plugin::orderBy('name')->get(),
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'plugin' => 'required|file',
        ]);

        try {
            $this->plugins->upload($request->file('plugin'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.plugin')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.plugin')->with('success', 'Plugin dipasang (nonaktif). Aktifkan setelah memeriksa.');
    }

    public function toggle(Plugin $plugin)
    {
        try {
            if ($plugin->is_active) {
                $this->plugins->deactivate($plugin);
                $message = 'Plugin dinonaktifkan.';
            } else {
                $this->plugins->activate($plugin);
                $message = 'Plugin diaktifkan.';
            }
        } catch (\Throwable $e) {
            return redirect()->route('admin.plugin')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.plugin')->with('success', $message);
    }

    public function destroy(Request $request, Plugin $plugin)
    {
        $withData = (bool) $request->input('with_data');
        $this->plugins->delete($plugin, $withData);

        return redirect()->route('admin.plugin')->with('success', 'Plugin dihapus.');
    }
}