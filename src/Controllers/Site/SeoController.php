<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SeoController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function sitemap(Request $request, Response $response): Response
    {
        $urls = [
            ['loc' => base_url('/'), 'priority' => '1.0'],
            ['loc' => base_url('/loja'), 'priority' => '0.9'],
            ['loc' => base_url('/ofertas'), 'priority' => '0.8'],
        ];

        foreach ($this->categories->all(onlyActive: true) as $category) {
            $urls[] = ['loc' => base_url('/categoria/' . $category['slug']), 'priority' => '0.7'];
        }

        foreach ($this->products->searchCatalog() as $product) {
            $urls[] = ['loc' => base_url('/produto/' . $product['slug']), 'priority' => '0.6'];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>' . htmlspecialchars($url['loc'], ENT_XML1) . '</loc><priority>' . $url['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        $response->getBody()->write($xml);

        return $response->withHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(Request $request, Response $response): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /carrinho',
            'Disallow: /finalizar-pedido',
            'Sitemap: ' . base_url('/sitemap.xml'),
        ];

        $response->getBody()->write(implode("\n", $lines) . "\n");

        return $response->withHeader('Content-Type', 'text/plain; charset=UTF-8');
    }
}
