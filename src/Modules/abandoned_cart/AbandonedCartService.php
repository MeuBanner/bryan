<?php

declare(strict_types=1);

namespace App\Modules\abandoned_cart;

use App\Repositories\CartRepository;
use App\Services\Settings\FeatureManager;

final class AbandonedCartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly FeatureManager $features,
    ) {
    }

    /** Marca carrinhos inativos como abandonados. Pensado para rodar via CLI/cron. */
    public function markAbandonedCarts(): int
    {
        if (!$this->features->isEnabled('abandoned_cart_enabled')) {
            return 0;
        }

        $thresholdHours = (int) $this->features->setting('abandoned_cart_threshold_hours', 2);
        $candidates = $this->carts->findAbandonedCandidates($thresholdHours);

        foreach ($candidates as $cart) {
            $this->carts->markStatus((int) $cart['id'], 'abandoned');
        }

        return count($candidates);
    }
}
