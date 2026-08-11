<?php

declare(strict_types=1);

namespace App\Services\Order\CheckoutMode;

/**
 * Reservado para pagamento direto no site (sem WhatsApp). Não implementado nesta versão -
 * por enquanto apenas leva o cliente para a página de status do pedido.
 */
final class OnlineCheckoutMode implements CheckoutModeInterface
{
    public function resolve(array $order, array $items): array
    {
        return ['redirect_url' => base_url('/pedido/' . $order['order_number'])];
    }
}
