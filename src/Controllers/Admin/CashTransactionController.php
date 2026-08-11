<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CashTransactionRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CashTransactionController
{
    use AjaxRespondTrait;

    private const CATEGORIES = [
        'entrada' => ['Venda', 'Outros recebimentos'],
        'saida' => ['Compra de mercadoria', 'Frete', 'Marketing', 'Despesas', 'Outros'],
    ];

    public function __construct(
        private readonly Twig $view,
        private readonly CashTransactionRepository $transactions,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));
        $type = $request->getQueryParams()['type'] ?? null;

        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        return $this->view->render($response, 'admin/cash/index.twig', [
            'result' => $this->transactions->paginate($page, 30, in_array($type, ['entrada', 'saida'], true) ? $type : null),
            'totals' => $this->transactions->totals(),
            'monthTotals' => $this->transactions->totals($monthStart, date('Y-m-t')),
            'categories' => self::CATEGORIES,
            'filterType' => $type,
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/cash/form.twig', [
            'transaction' => null,
            'categories' => self::CATEGORIES,
            'flash' => flash_pull(),
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $transaction = $this->transactions->find((int) $args['id']);

        if (!$transaction) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/cash/form.twig', [
            'transaction' => $transaction,
            'categories' => self::CATEGORIES,
            'flash' => flash_pull(),
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        return $this->save($request, $response, null);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        return $this->save($request, $response, (int) $args['id']);
    }

    private function save(Request $request, Response $response, ?int $id): Response
    {
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/financeiro');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $payload = array_merge($data, ['admin_user_id' => $_SESSION['admin_user_id'] ?? null]);

        if ($id) {
            $this->transactions->update($id, $payload);

            return $this->respondSaved($request, $response, true, 'Lançamento atualizado.', '/admin/financeiro');
        }

        $newId = $this->transactions->create($payload);

        return $this->respondSaved($request, $response, true, 'Lançamento registrado.', '/admin/financeiro', "/admin/financeiro/$newId/editar");
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->transactions->delete((int) $args['id']);
            flash_set('success', 'Lançamento removido.');
        }

        return $response->withHeader('Location', base_url('/admin/financeiro'))->withStatus(302);
    }
}
