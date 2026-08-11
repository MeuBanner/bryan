<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Support\Database;

$config = require dirname(__DIR__) . '/config/settings.php';
$pdo = Database::connect($config['db']);

function upsertSetting(PDO $pdo, string $key, mixed $value, string $type, string $description): void
{
    $stored = match ($type) {
        'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
        'boolean' => $value ? '1' : '0',
        default => (string) $value,
    };

    $stmt = $pdo->prepare(
        'INSERT INTO settings (`key`, value, type, description)
         VALUES (:key, :value, :type, :description)
         ON DUPLICATE KEY UPDATE description = VALUES(description)'
    );

    $stmt->execute([
        'key' => $key,
        'value' => $stored,
        'type' => $type,
        'description' => $description,
    ]);
}

$settings = [
    // Funcionalidades opcionais - todas desativadas por padrao (item 13 da especificacao)
    ['customer_data_enabled', false, 'boolean', 'Solicitar dados do cliente antes de finalizar o pedido'],
    ['coupon_enabled', false, 'boolean', 'Cupons de desconto'],
    ['shipping_enabled', false, 'boolean', 'Calculo de frete'],
    ['pix_enabled', false, 'boolean', 'Pagamento via Pix'],
    ['mercadopago_enabled', false, 'boolean', 'Integracao com Mercado Pago'],
    ['abandoned_cart_enabled', false, 'boolean', 'Recuperacao de carrinho abandonado'],
    ['whatsapp_recovery_enabled', false, 'boolean', 'Recuperacao de carrinho via WhatsApp'],
    ['email_recovery_enabled', false, 'boolean', 'Recuperacao de carrinho via e-mail'],
    ['online_checkout_enabled', false, 'boolean', 'Checkout online (pagamento direto no site)'],
    ['popups_enabled', false, 'boolean', 'Popup de ofertas no site'],

    // Configuracao geral do checkout
    ['checkout_mode', 'whatsapp', 'string', 'Modo de finalizacao: whatsapp, whatsapp_payment ou online'],

    // Identificacao do cliente
    ['customer_data_required_fields', ['name' => true, 'whatsapp' => true, 'email' => false, 'note' => false], 'json', 'Campos obrigatorios do formulario de identificacao do cliente'],

    // Carrinho abandonado
    ['abandoned_cart_threshold_hours', 2, 'integer', 'Horas de inatividade para considerar o carrinho abandonado'],

    // Dados da loja / WhatsApp
    ['store_name', 'Loja de Facas', 'string', 'Nome da loja exibido no site e nas mensagens'],
    ['whatsapp_number', '5599999999999', 'string', 'Numero de WhatsApp da loja (com DDI e DDD, apenas digitos)'],
    ['whatsapp_default_message', 'Olá! Gostaria de obter informações sobre os produtos.', 'string', 'Mensagem padrao do botao flutuante de WhatsApp'],
    ['store_email', '', 'string', 'E-mail de contato da loja'],
    ['store_phone', '', 'string', 'Telefone da loja'],
    ['store_address', '', 'string', 'Endereco da loja'],
    ['store_instagram', '', 'string', 'Link do Instagram'],
    ['store_facebook', '', 'string', 'Link do Facebook'],
    ['store_logo', '', 'string', 'Caminho do logo da loja'],
    ['store_favicon', '', 'string', 'Caminho do favicon da loja'],

    // Aparencia
    ['color_primary', '#a9762c', 'string', 'Cor de destaque principal do site'],
    ['color_secondary', '#24231f', 'string', 'Cor secundaria (texto/tema)'],

    // SEO
    ['seo_title', 'Loja de Facas - facas profissionais e artesanais', 'string', 'Titulo padrao para SEO'],
    ['seo_meta_description', 'Facas de cozinha, esportivas, para churrasco e artesanais. Compre pelo WhatsApp.', 'string', 'Meta description padrao'],
    ['google_analytics_id', '', 'string', 'ID do Google Analytics (opcional)'],
    ['google_search_console', '', 'string', 'Codigo de verificacao do Google Search Console (opcional)'],

    // Funcionamento
    ['store_open', true, 'boolean', 'Loja aberta para vendas'],
    ['maintenance_message', 'Estamos em manutenção. Voltamos em breve!', 'string', 'Mensagem exibida quando a loja estiver fechada'],

    // E-mail (SMTP) - preparado, nao enviado nesta versao
    ['smtp_host', '', 'string', 'Servidor SMTP para recuperacao por e-mail'],
    ['smtp_port', 587, 'integer', 'Porta SMTP'],
    ['smtp_user', '', 'string', 'Usuario SMTP'],
    ['smtp_pass', '', 'string', 'Senha SMTP'],
    ['smtp_from_email', '', 'string', 'E-mail remetente'],
    ['smtp_from_name', '', 'string', 'Nome do remetente'],

    // Frete
    ['shipping_provider', 'none', 'string', 'Provedor de frete: none, correios, melhorenvio'],
];

foreach ($settings as [$key, $value, $type, $description]) {
    upsertSetting($pdo, $key, $value, $type, $description);
}

echo "Settings padrao aplicadas.\n";

// Admin user
$adminEmail = 'williammeneghetti@gmail.com';
$exists = $pdo->prepare('SELECT id FROM admin_users WHERE email = :email');
$exists->execute(['email' => $adminEmail]);

if (!$exists->fetch()) {
    $password = bin2hex(random_bytes(6));
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO admin_users (name, email, password_hash, status) VALUES (:name, :email, :hash, :status)'
    );
    $stmt->execute([
        'name' => 'William Meneghetti',
        'email' => $adminEmail,
        'hash' => $hash,
        'status' => 'active',
    ]);

    echo "Admin criado:\n";
    echo "  E-mail: $adminEmail\n";
    echo "  Senha:  $password\n";
    echo "  (Guarde esta senha agora, ela nao sera exibida novamente)\n";
} else {
    echo "Admin $adminEmail ja existe, mantido sem alteracoes.\n";
}

// Categoria e produto de exemplo
$catStmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
$catStmt->execute(['slug' => 'facas-de-cozinha']);
$category = $catStmt->fetch();

if (!$category) {
    $pdo->prepare(
        'INSERT INTO categories (name, slug, description, status, sort_order) VALUES (:name, :slug, :description, :status, 0)'
    )->execute([
        'name' => 'Facas de Cozinha',
        'slug' => 'facas-de-cozinha',
        'description' => 'Facas profissionais para uso na cozinha.',
        'status' => 'active',
    ]);
    $categoryId = (int) $pdo->lastInsertId();
} else {
    $categoryId = (int) $category['id'];
}

$prodStmt = $pdo->prepare('SELECT id FROM products WHERE slug = :slug');
$prodStmt->execute(['slug' => 'faca-chef-8-polegadas']);

if (!$prodStmt->fetch()) {
    $pdo->prepare(
        'INSERT INTO products (category_id, name, slug, description, price, stock_quantity, manage_stock, status, weight, height, width, length)
         VALUES (:category_id, :name, :slug, :description, :price, :stock, 1, :status, :weight, :height, :width, :length)'
    )->execute([
        'category_id' => $categoryId,
        'name' => 'Faca Chef 8 Polegadas',
        'slug' => 'faca-chef-8-polegadas',
        'description' => 'Faca de chef em aco inoxidavel, cabo ergonomico, 8 polegadas.',
        'price' => 189.90,
        'stock' => 25,
        'status' => 'active',
        'weight' => 0.350,
        'height' => 3.5,
        'width' => 5,
        'length' => 33,
    ]);

    echo "Categoria e produto de exemplo criados.\n";
} else {
    echo "Produto de exemplo ja existe, mantido sem alteracoes.\n";
}

echo "Seed concluido.\n";
