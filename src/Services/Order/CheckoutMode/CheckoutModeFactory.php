<?php

declare(strict_types=1);

namespace App\Services\Order\CheckoutMode;

use App\Services\Settings\FeatureManager;

final class CheckoutModeFactory
{
    public function __construct(
        private readonly WhatsappCheckoutMode $whatsapp,
        private readonly WhatsappPaymentCheckoutMode $whatsappPayment,
        private readonly OnlineCheckoutMode $online,
        private readonly FeatureManager $features,
    ) {
    }

    public function resolveModeKey(): string
    {
        $mode = (string) $this->features->setting('checkout_mode', 'whatsapp');

        if ($mode === 'online' && !$this->features->isEnabled('online_checkout_enabled')) {
            return 'whatsapp';
        }

        if ($mode === 'whatsapp_payment' && !($this->features->isEnabled('pix_enabled') || $this->features->isEnabled('mercadopago_enabled'))) {
            return 'whatsapp';
        }

        return $mode;
    }

    public function get(): CheckoutModeInterface
    {
        return match ($this->resolveModeKey()) {
            'whatsapp_payment' => $this->whatsappPayment,
            'online' => $this->online,
            default => $this->whatsapp,
        };
    }
}
