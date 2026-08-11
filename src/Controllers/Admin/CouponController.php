<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CouponController
{
    public function __construct(
        private readonly Twig $view,
        private readonly CouponRepository $coupons,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));

        return $this->view->render($response, 'admin/coupons/index.twig', [
            'result' => $this->coupons->paginate($page, 20),
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/coupons/form.twig', [
            'coupon' => null,
            'selectedProducts' => [],
            'selectedCategories' => [],
            'products' => $this->products->findActiveForCatalog(),
            'categories' => $this->categories->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $coupon = $this->coupons->find((int) $args['id']);

        if (!$coupon) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/coupons/form.twig', [
            'coupon' => $coupon,
            'selectedProducts' => $this->coupons->productIds((int) $coupon['id']),
            'selectedCategories' => $this->coupons->categoryIds((int) $coupon['id']),
            'products' => $this->products->findActiveForCatalog(),
            'categories' => $this->categories->all(),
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
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/cupons'))->withStatus(302);
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));

        if ($code === '') {
            flash_set('error', 'Informe o código do cupom.');
            $redirect = $id ? "/admin/cupons/$id/editar" : '/admin/cupons/novo';

            return $response->withHeader('Location', base_url($redirect))->withStatus(302);
        }

        if ($this->coupons->codeExists($code, $id)) {
            flash_set('error', 'Já existe um cupom com este código.');
            $redirect = $id ? "/admin/cupons/$id/editar" : '/admin/cupons/novo';

            return $response->withHeader('Location', base_url($redirect))->withStatus(302);
        }

        $payload = array_merge($data, [
            'code' => $code,
            'product_ids' => $data['product_ids'] ?? [],
            'category_ids' => $data['category_ids'] ?? [],
        ]);

        if ($id) {
            $this->coupons->update($id, $payload);
            flash_set('success', 'Cupom atualizado.');
        } else {
            $this->coupons->create($payload);
            flash_set('success', 'Cupom criado.');
        }

        return $response->withHeader('Location', base_url('/admin/cupons'))->withStatus(302);
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->coupons->delete((int) $args['id']);
            flash_set('success', 'Cupom removido.');
        }

        return $response->withHeader('Location', base_url('/admin/cupons'))->withStatus(302);
    }
}
