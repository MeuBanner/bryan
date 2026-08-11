<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Metadados de exibição das funcionalidades opcionais (nome/descrição/link de config).
 * O ESTADO ligado/desligado nunca fica aqui - sempre vem do banco (tabela settings).
 */
final class FeatureRegistry
{
    /** @return array<int, array{key: string, name: string, description: string, config_path: ?string}> */
    public static function optional(): array
    {
        return [
            [
                'key' => 'customer_data_enabled',
                'name' => 'Cadastro de cliente',
                'description' => 'Solicita nome, WhatsApp, e-mail e observação antes de finalizar o pedido.',
                'config_path' => '/admin/configuracoes/cliente',
            ],
            [
                'key' => 'coupon_enabled',
                'name' => 'Cupons de desconto',
                'description' => 'Permite aplicar cupons de desconto percentual ou fixo no carrinho.',
                'config_path' => '/admin/cupons',
            ],
            [
                'key' => 'shipping_enabled',
                'name' => 'Cálculo de frete',
                'description' => 'Exibe cálculo de frete por CEP no carrinho (Correios, Melhor Envio, etc).',
                'config_path' => '/admin/configuracoes/frete',
            ],
            [
                'key' => 'pix_enabled',
                'name' => 'Pagamento via Pix',
                'description' => 'Habilita os campos e o fluxo de pagamento via Pix nos pedidos.',
                'config_path' => '/admin/configuracoes/pix',
            ],
            [
                'key' => 'mercadopago_enabled',
                'name' => 'Mercado Pago',
                'description' => 'Integração com o Mercado Pago (Pix, cartão, link de pagamento).',
                'config_path' => '/admin/configuracoes/mercadopago',
            ],
            [
                'key' => 'abandoned_cart_enabled',
                'name' => 'Recuperação de carrinho',
                'description' => 'Identifica carrinhos abandonados após um período configurável.',
                'config_path' => '/admin/configuracoes/carrinho-abandonado',
            ],
            [
                'key' => 'whatsapp_recovery_enabled',
                'name' => 'Recuperação via WhatsApp',
                'description' => 'Prepara o envio de mensagem de recuperação de carrinho via WhatsApp.',
                'config_path' => '/admin/configuracoes/carrinho-abandonado',
            ],
            [
                'key' => 'email_recovery_enabled',
                'name' => 'Recuperação via e-mail',
                'description' => 'Prepara o envio de e-mail de recuperação de carrinho (SMTP).',
                'config_path' => '/admin/configuracoes/email',
            ],
            [
                'key' => 'online_checkout_enabled',
                'name' => 'Checkout online',
                'description' => 'Reservado para pagamento direto no site, sem sair para o WhatsApp.',
                'config_path' => null,
            ],
            [
                'key' => 'popups_enabled',
                'name' => 'Popup de ofertas',
                'description' => 'Exibe um popup administrável no site (imagem, texto e botão), com atraso e limite de exibição configuráveis.',
                'config_path' => '/admin/popups',
            ],
        ];
    }

    /** Funcionalidades núcleo, sempre ativas e não desligáveis pelo painel. */
    public static function core(): array
    {
        return [
            ['name' => 'Catálogo', 'description' => 'Categorias e produtos.'],
            ['name' => 'Carrinho', 'description' => 'Carrinho de compras server-side.'],
            ['name' => 'Pedido via WhatsApp', 'description' => 'Criação de pedido e finalização via WhatsApp.'],
            ['name' => 'Estoque', 'description' => 'Controle de quantidade em estoque por produto.'],
            ['name' => 'Administração', 'description' => 'Painel administrativo.'],
        ];
    }
}
