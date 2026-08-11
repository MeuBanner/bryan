<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class DashboardController
{
    public function __construct(
        private readonly Twig $view,
        private readonly PDO $pdo,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $stats = [
            'products' => (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
            'categories' => (int) $this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'orders' => (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'orders_today' => (int) $this->pdo->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()')->fetchColumn(),
            'abandoned_carts' => (int) $this->pdo->query("SELECT COUNT(*) FROM carts WHERE status = 'abandoned'")->fetchColumn(),
        ];

        $recentOrders = $this->pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll();

        return $this->view->render($response, 'admin/dashboard.twig', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }
}
