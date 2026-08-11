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
        $search = trim((string) ($request->getQueryParams()['q'] ?? ''));

        return $this->view->render($response, 'site/catalog.twig', [
            'products' => $this->products->findActiveForCatalog(null, $search ?: null),
            'categories' => $this->categories->all(onlyActive: true),
            'currentCategory' => null,
            'search' => $search,
        ]);
    }

    public function category(Request $request, Response $response, array $args): Response
    {
        $category = $this->categories->findBySlug($args['slug']);

        if (!$category || $category['status'] !== 'active') {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'site/catalog.twig', [
            'products' => $this->products->findActiveForCatalog((int) $category['id']),
            'categories' => $this->categories->all(onlyActive: true),
            'currentCategory' => $category,
            'search' => '',
        ]);
    }
}
