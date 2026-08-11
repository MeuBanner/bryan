<?php

declare(strict_types=1);

namespace App\Modules\whatsapp;

use App\Services\Settings\FeatureManager;

/**
 * Reservado para disparo de mensagem de recuperação de carrinho via WhatsApp.
 * O carrinho já guarda nome/whatsapp/itens (tabela carts) - falta apenas plugar
 * um provedor de envio (API oficial do WhatsApp, WPPConnect, etc) nesta classe.
 */
final class WhatsappRecoveryService
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function buildRecoveryMessage(array $cart): string
    {
        $storeName = (string) $this->features->setting('store_name', 'Loja');
        $name = $cart['customer_name'] ?: 'tudo bem';

        return "Olá, {$name}! Você deixou alguns produtos no carrinho da {$storeName}. "
            . 'Eles ainda estão disponíveis. Clique aqui para continuar seu pedido: '
            . base_url('/carrinho');
    }

    public function send(array $cart): bool
    {
        if (!$this->features->isEnabled('whatsapp_recovery_enabled')) {
            return false;
        }

        // Reservado: integrar com um provedor de envio de WhatsApp (não implementado nesta versão).
        return false;
    }
}
