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
            return $this->respond($request, $response, false, 'Sessão expirada, atualize a página e tente novamente.', $cart);
        }

        try {
            $updated = $this->cartService->addItem($cart, (int) ($data['product_id'] ?? 0), (int) ($data['quantity'] ?? 1));

            return $this->respond($request, $response, true, 'Produto adicionado ao carrinho.', null, $updated);
        } catch (\RuntimeException $e) {
            return $this->respond($request, $response, false, $e->getMessage(), $cart);
        }
    }

    public function updateItem(Request $request, Response $response, array $args): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respond($request, $response, false, 'Sessão expirada, atualize a página e tente novamente.', $cart);
        }

        try {
            $updated = $this->cartService->updateItemQuantity($cart, (int) $args['id'], (int) ($data['quantity'] ?? 1));

            return $this->respond($request, $response, true, null, null, $updated);
        } catch (\RuntimeException $e) {
            return $this->respond($request, $response, false, $e->getMessage(), $cart);
        }
    }

    public function removeItem(Request $request, Response $response, array $args): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respond($request, $response, false, 'Sessão expirada, atualize a página e tente novamente.', $cart);
        }

        try {
            $updated = $this->cartService->removeItem($cart, (int) $args['id']);

            return $this->respond($request, $response, true, 'Item removido do carrinho.', null, $updated);
        } catch (\RuntimeException $e) {
            return $this->respond($request, $response, false, $e->getMessage(), $cart);
        }
    }

    public function applyCoupon(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respond($request, $response, false, 'Sessão expirada, atualize a página e tente novamente.', $cart);
        }

        $result = $this->cartService->applyCoupon($cart, trim((string) ($data['code'] ?? '')));

        return $this->respond($request, $response, $result['ok'], $result['message'], null, $result['cart']);
    }

    public function removeCoupon(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respond($request, $response, false, 'Sessão expirada, atualize a página e tente novamente.', $cart);
        }

        $updated = $this->cartService->removeCoupon($cart);

        return $this->respond($request, $response, true, 'Cupom removido.', null, $updated);
    }

    /**
     * Responde em JSON para chamadas AJAX (fetch) e em redirect classico para
     * submits de formulario normais, sem duplicar a logica de cada acao.
     *
     * @param array|null $cartRow linha crua de `carts`, usada so quando precisamos recarregar em caso de erro
     * @param array|null $cartArray carrinho ja serializado (retorno do CartService)
     */
    private function respond(Request $request, Response $response, bool $ok, ?string $message, ?array $cartRow, ?array $cartArray = null): Response
    {
        $cartArray ??= $cartRow ? $this->cartService->toArray($cartRow) : null;

        if ($this->wantsJson($request)) {
            $payload = [
                'ok' => $ok,
                'message' => $message,
                'cart' => $cartArray,
                'cart_count' => $cartArray ? array_sum(array_column($cartArray['items'], 'quantity')) : 0,
            ];
            $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));

            return $response->withHeader('Content-Type', 'application/json')->withStatus($ok ? 200 : 422);
        }

        if ($message) {
            flash_set($ok ? 'success' : 'error', $message);
        }

        return $this->redirectToCart($response);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest'
            || str_contains($request->getHeaderLine('Accept'), 'application/json');
    }

    private function redirectToCart(Response $response): Response
    {
        return $response->withHeader('Location', base_url('/carrinho'))->withStatus(302);
    }
}
