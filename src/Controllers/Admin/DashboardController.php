<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class DashboardController
{
    public function __construct(
        private readonly Twig $view,
        private readonly PDO $pdo,
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = :today AND status != 'cancelled'"
        );
        $stmt->execute(['today' => $today]);
        $salesToday = (float) $stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE created_at >= :month_start AND status != 'cancelled'"
        );
        $stmt->execute(['month_start' => $monthStart]);
        $revenueMonth = (float) $stmt->fetchColumn();

        $stats = [
            'sales_today' => $salesToday,
            'revenue_month' => $revenueMonth,
            'orders_pending' => (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'in_whatsapp', 'awaiting_payment')")->fetchColumn(),
            'products' => (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
            'orders_today' => (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
            'low_stock' => count($this->products->lowStock()),
            'out_of_stock' => count($this->products->outOfStock()),
            'abandoned_carts' => (int) $this->pdo->query("SELECT COUNT(*) FROM carts WHERE status = 'abandoned'")->fetchColumn(),
        ];

        $recentOrders = $this->pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll();

        $last14From = date('Y-m-d', strtotime('-13 days'));
        $salesByDay = $this->orders->salesTotalsByDay($last14From, $today);
        $chartLabels = [];
        $chartValues = [];
        $byDay = [];
        foreach ($salesByDay as $row) {
            $byDay[$row['day']] = (float) $row['total'];
        }
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $chartLabels[] = date('d/m', strtotime($day));
            $chartValues[] = $byDay[$day] ?? 0;
        }

        $topProducts = $this->orders->topProducts(date('Y-m-01'), $today, 5);

        return $this->view->render($response, 'admin/dashboard.twig', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'topProducts' => $topProducts,
        ]);
    }
}
