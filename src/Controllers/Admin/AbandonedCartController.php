<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CartRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class AbandonedCartController
{
    public function __construct(
        private readonly Twig $view,
        private readonly CartRepository $carts,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));

        $result = $this->carts->listAbandoned($page, 20);
        $result['items'] = array_map(function (array $cart) {
            $cart['items'] = $this->carts->items((int) $cart['id']);

            return $cart;
        }, $result['items']);

        return $this->view->render($response, 'admin/abandoned_carts/index.twig', [
            'result' => $result,
        ]);
    }
}
