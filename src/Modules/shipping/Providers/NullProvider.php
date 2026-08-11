<?php

declare(strict_types=1);

namespace App\Modules\shipping\Providers;

/**
 * Provider padrão enquanto nenhuma integração real (Correios, Melhor Envio, ...) está configurada.
 * Mantém a UI funcional e sinaliza indisponibilidade em vez de quebrar o carrinho.
 */
final class NullProvider implements ShippingProviderInterface
{
    public function calculate(string $zipCode, array $cartItems): array
    {
        return [];
    }
}
