<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Modules\coupons\CouponService;
use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\ProductRepository;
use App\Services\Settings\FeatureManager;
use RuntimeException;

final class CartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductRepository $products,
        private readonly CouponRepository $couponRepository,
        private readonly CouponService $couponService,
        private readonly FeatureManager $features,
    ) {
    }

    public function getOrCreateByToken(?string $token): array
    {
        if ($token) {
            $cart = $this->carts->findByToken($token);
            if ($cart && $cart['status'] === 'active') {
                return $cart;
            }
        }

        $newToken = cart_token_generate();
        $id = $this->carts->create($newToken);

        return $this->carts->find($id);
    }

    public function addItem(array $cart, int $productId, int $quantity): array
    {
        $product = $this->products->find($productId);

        if (!$product || $product['status'] !== 'active') {
            throw new RuntimeException('Produto indisponível.');
        }

        $quantity = max(1, $quantity);

        $existing = $this->carts->findItem((int) $cart['id'], $productId);
        $desiredQty = $quantity + ($existing ? (int) $existing['quantity'] : 0);

        if ($product['manage_stock'] && $desiredQty > (int) $product['stock_quantity']) {
            throw new RuntimeException('Quantidade solicitada indisponível em estoque.');
        }

        $price = $product['promo_price'] !== null ? (float) $product['promo_price'] : (float) $product['price'];

        if ($existing) {
            $this->carts->updateItemQuantity((int) $existing['id'], $desiredQty);
        } else {
            $this->carts->addItem((int) $cart['id'], $productId, $product['name'], $price, $quantity);
        }

        return $this->recalculate($cart);
    }

    public function updateItemQuantity(array $cart, int $itemId, int $quantity): array
    {
        if ($quantity <= 0) {
            $this->carts->removeItem($itemId);

            return $this->recalculate($cart);
        }

        $items = $this->carts->items((int) $cart['id']);
        $item = $this->findOwnedItem($items, $itemId);

        if ($item['product_manage_stock'] && $quantity > (int) $item['product_stock']) {
            throw new RuntimeException('Quantidade solicitada indisponível em estoque.');
        }

        $this->carts->updateItemQuantity($itemId, $quantity);

        return $this->recalculate($cart);
    }

    public function removeItem(array $cart, int $itemId): array
    {
        $items = $this->carts->items((int) $cart['id']);
        $this->findOwnedItem($items, $itemId);

        $this->carts->removeItem($itemId);

        return $this->recalculate($cart);
    }

    public function updateCustomerData(array $cart, ?string $name, ?string $whatsapp, ?string $email, ?string $note): array
    {
        $this->carts->updateCustomerData((int) $cart['id'], $name, $whatsapp, $email, $note);

        return $this->carts->find((int) $cart['id']);
    }

    /** @return array{ok: bool, message: string, cart: array} */
    public function applyCoupon(array $cart, string $code): array
    {
        if (!$this->features->isEnabled('coupon_enabled')) {
            return ['ok' => false, 'message' => 'Cupons não estão disponíveis no momento.', 'cart' => $this->toArray($cart)];
        }

        $items = $this->carts->items((int) $cart['id']);

        if (!$items) {
            return ['ok' => false, 'message' => 'Seu carrinho está vazio.', 'cart' => $this->toArray($cart)];
        }

        $subtotal = $this->sumSubtotal($items);
        $result = $this->couponService->validate($code, $items, $subtotal, $cart['customer_whatsapp'] ?? null);

        if (!$result['ok']) {
            return ['ok' => false, 'message' => $result['message'], 'cart' => $this->toArray($cart)];
        }

        $couponId = (int) $result['coupon']['id'];
        $shipping = (float) $cart['shipping_total'];
        $total = max(0, $subtotal - $result['discount'] + $shipping);

        $this->carts->updateTotals((int) $cart['id'], $subtotal, $result['discount'], $shipping, $total, $couponId);

        $freshCart = $this->carts->find((int) $cart['id']);

        return ['ok' => true, 'message' => $result['message'], 'cart' => $this->toArray($freshCart)];
    }

    public function removeCoupon(array $cart): array
    {
        return $this->recalculate($cart, forceNoCoupon: true);
    }

    private function recalculate(array $cart, bool $forceNoCoupon = false): array
    {
        $cartId = (int) $cart['id'];
        $items = $this->carts->items($cartId);
        $subtotal = $this->sumSubtotal($items);

        $discount = 0.0;
        $couponId = null;

        if (!$forceNoCoupon && $cart['coupon_id']) {
            $coupon = $this->couponRepository->find((int) $cart['coupon_id']);
            if ($coupon) {
                $result = $this->couponService->validate($coupon['code'], $items, $subtotal, $cart['customer_whatsapp'] ?? null);
                if ($result['ok']) {
                    $discount = $result['discount'];
                    $couponId = (int) $coupon['id'];
                }
            }
        }

        $shipping = (float) $cart['shipping_total'];
        $total = max(0, $subtotal - $discount + $shipping);

        $this->carts->updateTotals($cartId, $subtotal, $discount, $shipping, $total, $couponId);

        return $this->toArray($this->carts->find($cartId));
    }

    private function sumSubtotal(array $items): float
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['price_snapshot'] * (int) $item['quantity'];
        }

        return round($subtotal, 2);
    }

    private function findOwnedItem(array $items, int $itemId): array
    {
        foreach ($items as $item) {
            if ((int) $item['id'] === $itemId) {
                return $item;
            }
        }

        throw new RuntimeException('Item não encontrado no carrinho.');
    }

    public function toArray(array $cart): array
    {
        $items = $this->carts->items((int) $cart['id']);

        return [
            'id' => (int) $cart['id'],
            'token' => $cart['cart_token'],
            'items' => array_map(static function (array $item) {
                return [
                    'id' => (int) $item['id'],
                    'product_id' => (int) $item['product_id'],
                    'name' => $item['product_name_snapshot'],
                    'slug' => $item['product_slug'],
                    'image' => $item['product_image'],
                    'price' => (float) $item['price_snapshot'],
                    'quantity' => (int) $item['quantity'],
                    'subtotal' => round((float) $item['price_snapshot'] * (int) $item['quantity'], 2),
                ];
            }, $items),
            'customer_name' => $cart['customer_name'],
            'customer_whatsapp' => $cart['customer_whatsapp'],
            'customer_email' => $cart['customer_email'],
            'customer_note' => $cart['customer_note'],
            'coupon_id' => $cart['coupon_id'] ? (int) $cart['coupon_id'] : null,
            'subtotal' => (float) $cart['subtotal'],
            'discount_total' => (float) $cart['discount_total'],
            'shipping_total' => (float) $cart['shipping_total'],
            'total' => (float) $cart['total'],
        ];
    }
}
