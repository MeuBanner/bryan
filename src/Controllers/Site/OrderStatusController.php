<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Repositories\OrderRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class OrderStatusController
{
    public function __construct(
        private readonly Twig $view,
        private readonly OrderRepository $orders,
    ) {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $order = $this->orders->findByNumber($args['numero']);

        if (!$order) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'site/order_status.twig', [
            'order' => $order,
            'items' => $this->orders->items((int) $order['id']),
        ]);
    }
}
