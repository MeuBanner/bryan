<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\OrderRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class OrderController
{
    public function __construct(
        private readonly Twig $view,
        private readonly OrderRepository $orders,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));

        return $this->view->render($response, 'admin/orders/index.twig', [
            'result' => $this->orders->paginate($page, 20),
            'flash' => flash_pull(),
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $order = $this->orders->find((int) $args['id']);

        if (!$order) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/orders/show.twig', [
            'order' => $order,
            'items' => $this->orders->items((int) $order['id']),
            'flash' => flash_pull(),
        ]);
    }

    public function updateStatus(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $status = $data['status'] ?? '';
            if (in_array($status, ['pending', 'in_whatsapp', 'confirmed', 'cancelled'], true)) {
                $this->orders->updateStatus((int) $args['id'], $status);
                flash_set('success', 'Status do pedido atualizado.');
            }
        }

        return $response->withHeader('Location', base_url('/admin/pedidos/' . $args['id']))->withStatus(302);
    }
}
