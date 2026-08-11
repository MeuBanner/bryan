<?php

declare(strict_types=1);

namespace App\Services\Order\CheckoutMode;

/**
 * Igual ao modo WhatsApp puro por enquanto - reservado para, quando Pix/Mercado Pago
 * estiverem ativos, oferecer a opção de pagamento antes/depois da conversa no WhatsApp
 * sem alterar o fluxo de criação do pedido.
 */
final class WhatsappPaymentCheckoutMode extends WhatsappCheckoutMode
{
}
