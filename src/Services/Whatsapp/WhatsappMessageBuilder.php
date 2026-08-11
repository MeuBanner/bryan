<?php

declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Services\Settings\FeatureManager;

final class WhatsappMessageBuilder
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function buildOrderMessage(array $order, array $items): string
    {
        $storeName = (string) $this->features->setting('store_name', 'Loja');

        $lines = [];
        $lines[] = "Olá, {$storeName}! Quero finalizar o pedido *#{$order['order_number']}*:";
        $lines[] = '';

        foreach ($items as $item) {
            $lines[] = "• {$item['quantity']}x {$item['product_name_snapshot']} — " . money((float) $item['subtotal']);
        }

        $lines[] = '';
        $lines[] = 'Subtotal: ' . money((float) $order['subtotal']);

        if ((float) $order['discount_total'] > 0) {
            $lines[] = 'Desconto: -' . money((float) $order['discount_total']);
        }

        if ((float) $order['shipping_total'] > 0) {
            $lines[] = 'Frete: ' . money((float) $order['shipping_total']);
        }

        $lines[] = 'Total: ' . money((float) $order['total']);

        if (!empty($order['customer_name'])) {
            $lines[] = '';
            $lines[] = 'Nome: ' . $order['customer_name'];
        }

        if (!empty($order['customer_note'])) {
            $lines[] = 'Observação: ' . $order['customer_note'];
        }

        return implode("\n", $lines);
    }

    public function buildWhatsappUrl(string $message): string
    {
        $number = preg_replace('/\D+/', '', (string) $this->features->setting('whatsapp_number', ''));

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
    }
}
