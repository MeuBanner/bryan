<?php

declare(strict_types=1);

namespace App\Modules\coupons;

use App\Repositories\CouponRepository;

final class CouponService
{
    public function __construct(private readonly CouponRepository $coupons)
    {
    }

    /**
     * Valida um cupom contra o conteúdo atual do carrinho.
     * Nunca confiar em desconto calculado no JavaScript - esta é a única fonte de verdade.
     *
     * @param array $cartItems itens do carrinho (com product_id, price_snapshot, quantity)
     * @return array{ok: bool, message: string, coupon: ?array, discount: float}
     */
    public function validate(string $code, array $cartItems, float $subtotal, ?string $customerWhatsapp): array
    {
        $coupon = $this->coupons->findActiveByCode($code);

        if (!$coupon) {
            return ['ok' => false, 'message' => 'Cupom não encontrado ou inativo.', 'coupon' => null, 'discount' => 0.0];
        }

        $now = new \DateTimeImmutable();

        if ($coupon['starts_at'] && $now < new \DateTimeImmutable($coupon['starts_at'])) {
            return ['ok' => false, 'message' => 'Este cupom ainda não está disponível.', 'coupon' => null, 'discount' => 0.0];
        }

        if ($coupon['ends_at'] && $now > new \DateTimeImmutable($coupon['ends_at'])) {
            return ['ok' => false, 'message' => 'Este cupom expirou.', 'coupon' => null, 'discount' => 0.0];
        }

        if ($coupon['min_order_value'] !== null && $subtotal < (float) $coupon['min_order_value']) {
            return [
                'ok' => false,
                'message' => 'Valor mínimo do pedido para este cupom: ' . money((float) $coupon['min_order_value']) . '.',
                'coupon' => null,
                'discount' => 0.0,
            ];
        }

        if ($coupon['usage_limit'] !== null && $this->coupons->usageCount((int) $coupon['id']) >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'message' => 'Este cupom atingiu o limite de utilizações.', 'coupon' => null, 'discount' => 0.0];
        }

        if ($coupon['usage_limit_per_customer'] !== null && $customerWhatsapp) {
            $used = $this->coupons->usageCountForCustomer((int) $coupon['id'], $customerWhatsapp);
            if ($used >= (int) $coupon['usage_limit_per_customer']) {
                return ['ok' => false, 'message' => 'Você já utilizou este cupom o máximo de vezes permitido.', 'coupon' => null, 'discount' => 0.0];
            }
        }

        $productIds = $this->coupons->productIds((int) $coupon['id']);
        $categoryIds = $this->coupons->categoryIds((int) $coupon['id']);

        $eligibleSubtotal = $subtotal;

        if ($productIds || $categoryIds) {
            $eligibleSubtotal = 0.0;
            foreach ($cartItems as $item) {
                $matchesProduct = $productIds && in_array((int) $item['product_id'], $productIds, true);
                $matchesCategory = $categoryIds && !empty($item['category_id']) && in_array((int) $item['category_id'], $categoryIds, true);

                if ($matchesProduct || $matchesCategory) {
                    $eligibleSubtotal += (float) $item['price_snapshot'] * (int) $item['quantity'];
                }
            }

            if ($eligibleSubtotal <= 0) {
                return ['ok' => false, 'message' => 'Este cupom não é válido para os produtos do seu carrinho.', 'coupon' => null, 'discount' => 0.0];
            }
        }

        $discount = $coupon['discount_type'] === 'percentage'
            ? round($eligibleSubtotal * ((float) $coupon['percentage_value'] / 100), 2)
            : min((float) $coupon['fixed_value'], $eligibleSubtotal);

        $discount = min($discount, $subtotal);

        return [
            'ok' => true,
            'message' => 'Cupom aplicado: ' . $coupon['code'],
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }
}
