<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class HomeController
{
    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'site/home.twig', [
            'products' => $this->products->findActiveForCatalog(),
            'categories' => $this->categories->all(onlyActive: true),
        ]);
    }
}
