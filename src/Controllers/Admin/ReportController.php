<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CashTransactionRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Support\ReportPeriod;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class ReportController
{
    public function __construct(
        private readonly Twig $view,
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly CashTransactionRepository $cashTransactions,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $q = $request->getQueryParams();
        [$from, $to, $preset] = ReportPeriod::resolve($q['period'] ?? null, $q['from'] ?? null, $q['to'] ?? null);

        $salesOrders = $this->orders->findBetween($from, $to);
        $salesTotal = array_sum(array_map(static fn ($o) => $o['status'] !== 'cancelled' ? (float) $o['total'] : 0, $salesOrders));

        return $this->view->render($response, 'admin/reports/index.twig', [
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
            'salesOrders' => $salesOrders,
            'salesTotal' => $salesTotal,
            'topProducts' => $this->orders->topProducts($from, $to),
            'lowStock' => $this->products->lowStock(),
            'outOfStock' => $this->products->outOfStock(),
            'cashTotals' => $this->cashTransactions->totals($from, $to),
        ]);
    }

    public function exportCsv(Request $request, Response $response): Response
    {
        $q = $request->getQueryParams();
        $type = $q['tipo'] ?? 'vendas';
        [$from, $to] = ReportPeriod::resolve($q['period'] ?? null, $q['from'] ?? null, $q['to'] ?? null);

        $stream = fopen('php://temp', 'w+');

        if ($type === 'estoque') {
            fputcsv($stream, ['Produto', 'Categoria', 'Estoque', 'Estoque mínimo', 'Preço']);
            foreach ($this->products->paginateForAdmin(1, 10000)['items'] as $p) {
                fputcsv($stream, [$p['name'], $p['category_name'], $p['stock_quantity'], $p['min_stock'], $p['price']]);
            }
            $filename = 'relatorio-estoque.csv';
        } elseif ($type === 'financeiro') {
            fputcsv($stream, ['Data', 'Tipo', 'Categoria', 'Descrição', 'Valor']);
            foreach ($this->cashTransactions->paginate(1, 10000)['items'] as $t) {
                fputcsv($stream, [$t['transaction_date'], $t['type'], $t['category'], $t['description'], $t['amount']]);
            }
            $filename = 'relatorio-financeiro.csv';
        } else {
            fputcsv($stream, ['Número', 'Data', 'Cliente', 'Status', 'Total']);
            foreach ($this->orders->findBetween($from, $to) as $o) {
                fputcsv($stream, [$o['order_number'], $o['created_at'], $o['customer_name'], $o['status'], $o['total']]);
            }
            $filename = 'relatorio-vendas.csv';
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $response->getBody()->write("\xEF\xBB\xBF" . $csv);

        return $response
            ->withHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}
