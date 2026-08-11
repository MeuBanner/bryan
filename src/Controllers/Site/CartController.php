<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Services\Cart\CartService;
use App\Support\CartCookieTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CartController
{
    use CartCookieTrait;

    public function __construct(
        private readonly Twig $view,
        private readonly CartService $cartService,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);

        return $this->view->render($response, 'site/cart.twig', [
            'cart' => $this->cartService->toArray($cart),
            'flash' => flash_pull(),
        ]);
    }

    public function addItem(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $this->redirectToCart($response);
        }

        try {
            $this->cartService->addItem($cart, (int) ($data['product_id'] ?? 0), (int) ($data['quantity'] ?? 1));
            flash_set('success', 'Produto adicionado ao carrinho.');
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }

        return $this->redirectToCart($response);
    }

    public function updateItem(Request $request, Response $response, array $args): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $this->redirectToCart($response);
        }

        try {
            $this->cartService->updateItemQuantity($cart, (int) $args['id'], (int) ($data['quantity'] ?? 1));
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }

        return $this->redirectToCart($response);
    }

    public function removeItem(Request $request, Response $response, array $args): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $this->redirectToCart($response);
        }

        try {
            $this->cartService->removeItem($cart, (int) $args['id']);
            flash_set('success', 'Item removido do carrinho.');
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }

        return $this->redirectToCart($response);
    }

    public function applyCoupon(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $this->redirectToCart($response);
        }

        $result = $this->cartService->applyCoupon($cart, trim((string) ($data['code'] ?? '')));
        flash_set($result['ok'] ? 'success' : 'error', $result['message']);

        return $this->redirectToCart($response);
    }

    public function removeCoupon(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->cartService->removeCoupon($cart);
            flash_set('success', 'Cupom removido.');
        }

        return $this->redirectToCart($response);
    }

    private function redirectToCart(Response $response): Response
    {
        return $response->withHeader('Location', base_url('/carrinho'))->withStatus(302);
    }
}
