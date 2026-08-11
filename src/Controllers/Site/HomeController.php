<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\BannerRepository;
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
        private readonly BannerRepository $banners,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'site/home.twig', [
            'banners' => $this->banners->activeForDisplay(),
            'products' => $this->products->searchCatalog(['sort' => 'recent']),
            'featured' => $this->products->findFeatured(),
            'offers' => array_slice($this->products->findOffers(), 0, 4),
            'categories' => $this->categories->all(onlyActive: true),
        ]);
    }
}
