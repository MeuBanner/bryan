<?php

declare(strict_types=1);

namespace App\Modules\payments\pix;

/**
 * Reservado para geração de cobrança Pix (via Mercado Pago, Asaas, Efí, etc).
 * Os campos payment_qr_code/payment_qr_code_text já existem em `orders` para quando
 * esta integração for implementada - nenhuma chamada real é feita nesta versão.
 */
final class PixService
{
    public function generateCharge(array $order): array
    {
        return [
            'qr_code' => null,
            'qr_code_text' => null,
            'expires_at' => null,
        ];
    }
}
