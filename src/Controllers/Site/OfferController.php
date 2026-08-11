<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class OfferController
{
    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'site/offers.twig', [
            'products' => $this->products->findOffers(),
        ]);
    }
}
