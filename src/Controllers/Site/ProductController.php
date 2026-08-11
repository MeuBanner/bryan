<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class ProductController
{
    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $product = $this->products->findBySlug($args['slug']);

        if (!$product) {
            return $response->withStatus(404);
        }

        $category = $product['category_id'] ? $this->categories->find((int) $product['category_id']) : null;
        $images = $this->products->images((int) $product['id']);

        return $this->view->render($response, 'site/product.twig', [
            'product' => $product,
            'category' => $category,
            'images' => $images,
            'related' => $this->products->relatedTo($product),
        ]);
    }
}
