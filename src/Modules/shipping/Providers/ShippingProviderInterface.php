<?php

declare(strict_types=1);

namespace App\Modules\shipping\Providers;

interface ShippingProviderInterface
{
    /**
     * @param array $cartItems itens com weight/height/width/length/quantity
     * @return array<int, array{service: string, label: string, price: float, days: int}>
     */
    public function calculate(string $zipCode, array $cartItems): array;
}
