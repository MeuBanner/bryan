<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

trait CartCookieTrait
{
    private const CART_COOKIE_NAME = 'cart_token';

    /** @return array{0: array, 1: Response} */
    private function resolveCart(Request $request, Response $response): array
    {
        $cookies = $request->getCookieParams();
        $token = $cookies[self::CART_COOKIE_NAME] ?? null;

        $cart = $this->cartService->getOrCreateByToken($token);

        if ($cart['cart_token'] !== $token) {
            $response = $this->withCartCookie($response, $cart['cart_token']);
        }

        return [$cart, $response];
    }

    private function withCartCookie(Response $response, string $token): Response
    {
        $cookie = sprintf(
            '%s=%s; Path=%s; Max-Age=%d; HttpOnly; SameSite=Lax',
            self::CART_COOKIE_NAME,
            $token,
            base_path_prefix() ?: '/',
            60 * 60 * 24 * 90
        );

        return $response->withAddedHeader('Set-Cookie', $cookie);
    }
}
