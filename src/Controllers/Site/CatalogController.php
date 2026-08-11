<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CatalogController
{
    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function shop(Request $request, Response $response): Response
    {
        return $this->render($request, $response, null);
    }

    public function category(Request $request, Response $response, array $args): Response
    {
        $category = $this->categories->findBySlug($args['slug']);

        if (!$category || $category['status'] !== 'active') {
            return $response->withStatus(404);
        }

        return $this->render($request, $response, $category);
    }

    private function render(Request $request, Response $response, ?array $category): Response
    {
        $q = $request->getQueryParams();

        $filters = [
            'category_id' => $category['id'] ?? null,
            'brand' => $q['marca'] ?? null,
            'search' => trim((string) ($q['q'] ?? '')) ?: null,
            'min_price' => $q['preco_min'] ?? null,
            'max_price' => $q['preco_max'] ?? null,
            'only_offers' => !empty($q['ofertas']),
            'only_featured' => !empty($q['destaques']),
            'only_available' => !empty($q['disponivel']),
            'sort' => $q['ordenar'] ?? 'recent',
        ];

        return $this->view->render($response, 'site/catalog.twig', [
            'products' => $this->products->searchCatalog($filters),
            'categories' => $this->categories->all(onlyActive: true),
            'brands' => $this->products->distinctBrands(),
            'currentCategory' => $category,
            'filters' => $filters,
        ]);
    }
}
