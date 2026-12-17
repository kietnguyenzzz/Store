<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;

final class HomeController
{
    public function index(Request $request): void
    {
        $products = new ProductRepository();
        $categories = new CategoryRepository();
        $users = new UserRepository();

        $featured = $products->findFeatured(6);
        $latest = $products->findLatest(6);
        $showcase = $featured[0] ?? ($latest[0] ?? null);

        Response::html(View::render('home', [
            'pageTitle' => 'Kho mã nguồn chất lượng cao',
            'featuredProducts' => $featured,
            'latestProducts' => $latest,
            'showcaseProduct' => $showcase,
            'categories' => $categories->activeWithCounts(),
            'techTags' => $products->distinctTechTags(10),
            'stats' => [
                'products' => $products->countActive(),
                'downloads' => $products->totalDownloads(),
                'customers' => max(120, $users->countAll()),
            ],
        ]));
    }

    public function sitemap(Request $request): void
    {
        $products = (new ProductRepository())->activeForSitemap();
        $categories = (new CategoryRepository())->activeWithCounts();

        $urls = [
            ['loc' => full_url('/'), 'priority' => '1.0'],
            ['loc' => full_url('/store'), 'priority' => '0.9'],
            ['loc' => full_url('/license-check'), 'priority' => '0.6'],
        ];
        foreach ($categories as $cat) {
            $urls[] = ['loc' => full_url('/store?category=' . urlencode((string) $cat['slug'])), 'priority' => '0.7'];
        }
        foreach ($products as $p) {
            $urls[] = [
                'loc' => full_url('/source/' . urlencode((string) $p['slug'])),
                'lastmod' => substr((string) ($p['updated_at'] ?? ''), 0, 10),
                'priority' => '0.8',
            ];
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $u) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if (!empty($u['lastmod'])) {
                $xml[] = '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
            }
            $xml[] = '    <priority>' . $u['priority'] . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        http_response_code(200);
        header('Content-Type: application/xml; charset=utf-8');
        echo implode("\n", $xml);
    }
}
