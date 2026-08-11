<?php

declare(strict_types=1);

namespace App\Services\Order\CheckoutMode;

interface CheckoutModeInterface
{
    /**
     * @return array{redirect_url: string}
     */
    public function resolve(array $order, array $items): array;
}
