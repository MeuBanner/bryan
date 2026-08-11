<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use App\Services\Stock\StockService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use Slim\Views\Twig;

final class StockController
{
    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
        private readonly StockMovementRepository $movements,
        private readonly StockService $stockService,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));
        $productId = $request->getQueryParams()['product_id'] ?? null;

        return $this->view->render($response, 'admin/stock/index.twig', [
            'result' => $this->movements->paginate($page, 30, $productId ? (int) $productId : null),
            'products' => $this->products->paginateForAdmin(1, 500)['items'],
            'lowStock' => $this->products->lowStock(),
            'outOfStock' => $this->products->outOfStock(),
            'flash' => flash_pull(),
        ]);
    }

    public function adjust(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/estoque'))->withStatus(302);
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        try {
            $this->stockService->adjust(
                (int) ($data['product_id'] ?? 0),
                (string) ($data['type'] ?? ''),
                (int) ($data['quantity'] ?? 0),
                $_SESSION['admin_user_id'] ?? null,
                trim((string) ($data['note'] ?? '')) ?: null
            );
            flash_set('success', 'Movimentação registrada.');
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }

        return $response->withHeader('Location', base_url('/admin/estoque'))->withStatus(302);
    }
}
