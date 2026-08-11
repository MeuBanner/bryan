<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Services\Order\CheckoutMode\CheckoutModeFactory;
use App\Services\Settings\FeatureManager;
use App\Services\Stock\StockService;
use PDO;
use RuntimeException;

final class OrderService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly CouponRepository $coupons,
        private readonly CustomerRepository $customers,
        private readonly FeatureManager $features,
        private readonly CheckoutModeFactory $checkoutModeFactory,
        private readonly StockService $stockService,
    ) {
    }

    /** @return array{order: array, items: array, redirect_url: string} */
    public function createFromCart(array $cart, array $customerInput): array
    {
        $items = $this->carts->items((int) $cart['id']);

        if (!$items) {
            throw new RuntimeException('Seu carrinho está vazio.');
        }

        $customerDataEnabled = $this->features->isEnabled('customer_data_enabled');
        $requiredFields = (array) $this->features->setting('customer_data_required_fields', []);

        $name = trim((string) ($customerInput['name'] ?? $cart['customer_name'] ?? ''));
        $whatsapp = trim((string) ($customerInput['whatsapp'] ?? $cart['customer_whatsapp'] ?? ''));
        $email = trim((string) ($customerInput['email'] ?? $cart['customer_email'] ?? ''));
        $note = trim((string) ($customerInput['note'] ?? $cart['customer_note'] ?? ''));

        if ($customerDataEnabled) {
            if (!empty($requiredFields['name']) && $name === '') {
                throw new RuntimeException('Informe seu nome para continuar.');
            }
            if (!empty($requiredFields['whatsapp']) && $whatsapp === '') {
                throw new RuntimeException('Informe seu WhatsApp para continuar.');
            }
            if (!empty($requiredFields['email']) && $email === '') {
                throw new RuntimeException('Informe seu e-mail para continuar.');
            }
            if (!empty($requiredFields['note']) && $note === '') {
                throw new RuntimeException('Informe uma observação para continuar.');
            }
        }

        $this->pdo->beginTransaction();

        try {
            foreach ($items as $item) {
                $product = $this->products->find((int) $item['product_id']);
                if (!$product || $product['status'] !== 'active') {
                    throw new RuntimeException("Produto '{$item['product_name_snapshot']}' não está mais disponível.");
                }
                if ($product['manage_stock'] && (int) $item['quantity'] > (int) $product['stock_quantity']) {
                    throw new RuntimeException("Estoque insuficiente para '{$product['name']}'.");
                }
            }

            $subtotal = (float) $cart['subtotal'];
            $discount = (float) $cart['discount_total'];
            $shipping = (float) $cart['shipping_total'];
            $total = (float) $cart['total'];
            $couponId = $cart['coupon_id'] ? (int) $cart['coupon_id'] : null;

            $customerId = $customerDataEnabled
                ? $this->customers->findOrCreate($name ?: null, $whatsapp ?: null, $email ?: null)
                : null;

            $orderNumber = order_number_generate($this->orders->countCreatedToday());

            $orderId = $this->orders->create([
                'order_number' => $orderNumber,
                'customer_id' => $customerId,
                'customer_name' => $name ?: null,
                'customer_whatsapp' => $whatsapp ?: null,
                'customer_email' => $email ?: null,
                'customer_note' => $note ?: null,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'total' => $total,
                'coupon_id' => $couponId,
                'checkout_mode' => $this->checkoutModeFactory->resolveModeKey(),
            ]);

            foreach ($items as $item) {
                $this->orders->addItem(
                    $orderId,
                    (int) $item['product_id'],
                    $item['product_name_snapshot'],
                    (float) $item['price_snapshot'],
                    (int) $item['quantity']
                );
                $this->stockService->decrementForOrder((int) $item['product_id'], (int) $item['quantity'], "Pedido {$orderNumber}");
                $this->products->incrementSales((int) $item['product_id'], (int) $item['quantity']);
            }

            if ($couponId) {
                $this->coupons->registerUsage($couponId, $orderId, $whatsapp ?: null);
            }

            $this->carts->clearItems((int) $cart['id']);
            $this->carts->markStatus((int) $cart['id'], 'converted');

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $order = $this->orders->find($orderId);
        $orderItems = $this->orders->items($orderId);

        $resolution = $this->checkoutModeFactory->get()->resolve($order, $orderItems);

        return ['order' => $order, 'items' => $orderItems, 'redirect_url' => $resolution['redirect_url']];
    }
}
