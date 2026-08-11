<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CashTransactionRepository;
use App\Repositories\OrderRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class OrderController
{
    use AjaxRespondTrait;

    private const STATUSES = ['pending', 'in_whatsapp', 'awaiting_payment', 'paid', 'shipped', 'completed', 'cancelled'];

    public function __construct(
        private readonly Twig $view,
        private readonly OrderRepository $orders,
        private readonly CashTransactionRepository $cashTransactions,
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
        $orderId = (int) $args['id'];
        $back = '/admin/pedidos/' . $orderId;

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', $back);
        }

        $status = $data['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            return $this->respondSaved($request, $response, false, 'Status inválido.', $back);
        }

        $this->orders->updateStatus($orderId, $status);

        if ($status === 'paid') {
            $this->registerSaleIncome($orderId);
        }

        return $this->respondSaved($request, $response, true, 'Status do pedido atualizado.', $back);
    }

    /** Lanca automaticamente a entrada no financeiro quando o pedido e marcado como pago, sem duplicar. */
    private function registerSaleIncome(int $orderId): void
    {
        if ($this->cashTransactions->existsForOrder($orderId)) {
            return;
        }

        $order = $this->orders->find($orderId);
        if (!$order) {
            return;
        }

        $this->cashTransactions->create([
            'type' => 'entrada',
            'category' => 'Venda',
            'description' => 'Venda referente ao pedido #' . $order['order_number'],
            'amount' => $order['total'],
            'transaction_date' => date('Y-m-d'),
            'payment_method' => null,
            'status' => 'confirmed',
            'note' => null,
            'order_id' => $orderId,
            'admin_user_id' => null,
        ]);
    }
}
