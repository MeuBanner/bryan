<?php

declare(strict_types=1);

namespace App\Services\Order\CheckoutMode;

use App\Services\Whatsapp\WhatsappMessageBuilder;

class WhatsappCheckoutMode implements CheckoutModeInterface
{
    public function __construct(protected readonly WhatsappMessageBuilder $messageBuilder)
    {
    }

    public function resolve(array $order, array $items): array
    {
        $message = $this->messageBuilder->buildOrderMessage($order, $items);

        return ['redirect_url' => $this->messageBuilder->buildWhatsappUrl($message)];
    }
}
