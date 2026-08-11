<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\ProductRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CouponController
{
    use AjaxRespondTrait;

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
        $formRedirect = $id ? "/admin/cupons/$id/editar" : '/admin/cupons/novo';

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/cupons');
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));

        if ($code === '') {
            return $this->respondSaved($request, $response, false, 'Informe o código do cupom.', $formRedirect);
        }

        if ($this->coupons->codeExists($code, $id)) {
            return $this->respondSaved($request, $response, false, 'Já existe um cupom com este código.', $formRedirect);
        }

        $payload = array_merge($data, [
            'code' => $code,
            'product_ids' => $data['product_ids'] ?? [],
            'category_ids' => $data['category_ids'] ?? [],
        ]);

        if ($id) {
            $this->coupons->update($id, $payload);

            return $this->respondSaved($request, $response, true, 'Cupom atualizado.', '/admin/cupons');
        }

        $newId = $this->coupons->create($payload);

        return $this->respondSaved($request, $response, true, 'Cupom criado.', '/admin/cupons', "/admin/cupons/$newId/editar");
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
