<?php

declare(strict_types=1);

namespace App\Modules\payments;

/**
 * Contrato comum para gateways de pagamento online (Mercado Pago, Pix manual, etc).
 * Nenhuma implementação real é obrigatória nesta versão - serve para plugar
 * um gateway de verdade depois sem alterar OrderService/CheckoutMode.
 */
interface PaymentGatewayInterface
{
    /** @return array{payment_id: string, qr_code: ?string, qr_code_text: ?string, expires_at: ?string} */
    public function createCharge(array $order): array;

    public function handleWebhook(array $payload): void;
}
