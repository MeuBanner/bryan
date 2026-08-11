<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Services\Cart\CartService;
use App\Services\Order\OrderService;
use App\Services\Settings\FeatureManager;
use App\Support\CartCookieTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use Slim\Views\Twig;

final class CheckoutController
{
    use CartCookieTrait;

    public function __construct(
        private readonly Twig $view,
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
        private readonly FeatureManager $features,
    ) {
    }

    public function show(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $cartData = $this->cartService->toArray($cart);

        if (!$cartData['items']) {
            flash_set('error', 'Seu carrinho está vazio.');

            return $response->withHeader('Location', base_url('/carrinho'))->withStatus(302);
        }

        return $this->view->render($response, 'site/checkout.twig', [
            'cart' => $cartData,
            'customerDataEnabled' => $this->features->isEnabled('customer_data_enabled'),
            'requiredFields' => (array) $this->features->setting('customer_data_required_fields', []),
            'flash' => flash_pull(),
        ]);
    }

    public function submit(Request $request, Response $response): Response
    {
        [$cart, $response] = $this->resolveCart($request, $response);
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/finalizar-pedido'))->withStatus(302);
        }

        try {
            $result = $this->orderService->createFromCart($cart, [
                'name' => $data['name'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'email' => $data['email'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            return $response->withHeader('Location', $result['redirect_url'])->withStatus(302);
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());

            return $response->withHeader('Location', base_url('/finalizar-pedido'))->withStatus(302);
        }
    }
}
