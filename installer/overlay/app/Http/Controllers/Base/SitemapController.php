<?php

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\Response;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Seo\SeoService;

class SitemapController extends Controller
{
    public function __construct(private SeoService $seo)
    {
    }

    public function index(): Response
    {
        $urls = '';
        foreach ($this->seo->publicPages() as $path) {
            $loc = url('/' . ltrim($path, '/'));
            $urls .= "  <url><loc>" . e($loc) . "</loc></url>\n";
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            . $urls
            . "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}