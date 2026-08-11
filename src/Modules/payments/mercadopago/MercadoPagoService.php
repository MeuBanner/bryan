<?php

declare(strict_types=1);

namespace App\Modules\payments\mercadopago;

use App\Modules\payments\PaymentGatewayInterface;
use App\Repositories\PaymentGatewaySettingsRepository;
use RuntimeException;

/**
 * Estrutura preparada para o Mercado Pago (Pix, cartão, link de pagamento).
 * Sem chamada real ao SDK/API nesta versão - as credenciais já ficam armazenadas
 * cifradas no backend, prontas para quando a integração for ligada.
 */
final class MercadoPagoService implements PaymentGatewayInterface
{
    public function __construct(private readonly PaymentGatewaySettingsRepository $settings)
    {
    }

    public function isConfigured(): bool
    {
        $config = $this->settings->find('mercadopago');

        return (bool) ($config['is_active'] ?? false) && !empty($config['access_token']);
    }

    public function createCharge(array $order): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Mercado Pago não está configurado.');
        }

        // Reservado: aqui entraria a chamada real ao SDK do Mercado Pago
        // (Payment/Preference API) usando o access_token armazenado cifrado.
        throw new RuntimeException('Integração com Mercado Pago ainda não implementada nesta versão.');
    }

    public function handleWebhook(array $payload): void
    {
        // Reservado: validar assinatura e atualizar orders.payment_status a partir da notificação.
    }
}
