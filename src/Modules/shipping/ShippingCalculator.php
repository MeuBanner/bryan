<?php

declare(strict_types=1);

namespace App\Modules\shipping;

use App\Modules\shipping\Providers\NullProvider;
use App\Modules\shipping\Providers\ShippingProviderInterface;
use App\Services\Settings\FeatureManager;

final class ShippingCalculator
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    private function resolveProvider(): ShippingProviderInterface
    {
        // Reservado: quando 'shipping_provider' for 'correios'/'melhorenvio', resolver o provider real aqui.
        return new NullProvider();
    }

    /** @return array{available: bool, options: array, message: ?string} */
    public function calculate(string $zipCode, array $cartItems): array
    {
        if (!$this->features->isEnabled('shipping_enabled')) {
            return ['available' => false, 'options' => [], 'message' => 'Cálculo de frete indisponível.'];
        }

        $options = $this->resolveProvider()->calculate($zipCode, $cartItems);

        if (!$options) {
            return [
                'available' => false,
                'options' => [],
                'message' => 'Nenhuma transportadora configurada ainda. Em breve o frete será calculado automaticamente.',
            ];
        }

        return ['available' => true, 'options' => $options, 'message' => null];
    }
}
