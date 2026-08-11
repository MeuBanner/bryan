<?php

declare(strict_types=1);

// Dados de demonstracao - opcional, roda separado do seed principal.
// Tudo aqui e claramente identificado como "(Demonstração)" e pode ser
// apagado a qualquer momento pelo painel admin sem afetar o restante do sistema.
//
// Uso: php database/seed_demo.php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Support\Database;

$config = require dirname(__DIR__) . '/config/settings.php';
$pdo = Database::connect($config['db']);

function findOrCreateCategory(PDO $pdo, string $name, string $slug, string $description): int
{
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
    $stmt->execute(['slug' => $slug]);
    if ($row = $stmt->fetch()) {
        return (int) $row['id'];
    }

    $pdo->prepare(
        'INSERT INTO categories (name, slug, description, status, sort_order) VALUES (:name, :slug, :description, "active", 0)'
    )->execute(['name' => $name, 'slug' => $slug, 'description' => $description]);

    return (int) $pdo->lastInsertId();
}

function findOrCreateProduct(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare('SELECT id FROM products WHERE slug = :slug');
    $stmt->execute(['slug' => $data['slug']]);
    if ($row = $stmt->fetch()) {
        return (int) $row['id'];
    }

    $columns = implode(', ', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    $pdo->prepare("INSERT INTO products ($columns) VALUES ($placeholders)")->execute($data);

    return (int) $pdo->lastInsertId();
}

$catEsportivas = findOrCreateCategory($pdo, 'Facas Esportivas', 'facas-esportivas', 'Facas para caça, pesca e trilha (Demonstração).');
$catChurrasco = findOrCreateCategory($pdo, 'Facas para Churrasco', 'facas-para-churrasco', 'Facas e conjuntos para churrasco (Demonstração).');
$catArtesanais = findOrCreateCategory($pdo, 'Facas Artesanais', 'facas-artesanais', 'Peças forjadas artesanalmente (Demonstração).');

$productIds = [];

$productIds[] = findOrCreateProduct($pdo, [
    'category_id' => $catEsportivas,
    'name' => 'Faca de Caça Trilha Pro (Demonstração)',
    'slug' => 'faca-de-caca-trilha-pro-demonstracao',
    'description' => 'Produto de demonstração. Faca tática para trilha e camping, lâmina em aço inoxidável.',
    'short_description' => 'Ideal para trilha e camping.',
    'price' => 249.90,
    'promo_price' => null,
    'sku' => 'DEMO-001',
    'internal_code' => 'INT-001',
    'brand' => 'TrailPro',
    'model' => 'TP-200',
    'material' => 'Aço inoxidável 440C',
    'stock_quantity' => 14,
    'min_stock' => 5,
    'manage_stock' => 1,
    'status' => 'active',
    'is_featured' => 1,
    'is_offer' => 0,
    'weight' => 0.280,
    'height' => 3.0,
    'width' => 4.5,
    'length' => 28,
]);

$productIds[] = findOrCreateProduct($pdo, [
    'category_id' => $catChurrasco,
    'name' => 'Conjunto Churrasco Master (Demonstração)',
    'slug' => 'conjunto-churrasco-master-demonstracao',
    'description' => 'Produto de demonstração. Conjunto com 3 facas para churrasco, cabo em madeira tratada.',
    'short_description' => 'Conjunto de 3 facas para churrasco.',
    'price' => 179.90,
    'promo_price' => 139.90,
    'sku' => 'DEMO-002',
    'internal_code' => 'INT-002',
    'brand' => 'Master Grill',
    'model' => 'MG-3',
    'material' => 'Aço carbono',
    'stock_quantity' => 3,
    'min_stock' => 5,
    'manage_stock' => 1,
    'status' => 'active',
    'is_featured' => 0,
    'is_offer' => 1,
    'offer_starts_at' => null,
    'offer_ends_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
    'weight' => 0.450,
    'height' => 3.5,
    'width' => 5,
    'length' => 30,
]);

$productIds[] = findOrCreateProduct($pdo, [
    'category_id' => $catArtesanais,
    'name' => 'Faca Artesanal Forjada (Demonstração)',
    'slug' => 'faca-artesanal-forjada-demonstracao',
    'description' => 'Produto de demonstração. Peça única forjada à mão, cabo em madeira nobre.',
    'short_description' => 'Peça única forjada à mão.',
    'price' => 459.00,
    'promo_price' => null,
    'sku' => 'DEMO-003',
    'internal_code' => 'INT-003',
    'brand' => 'Forjaria Artesanal',
    'model' => null,
    'material' => 'Aço damasco',
    'stock_quantity' => 6,
    'min_stock' => 2,
    'manage_stock' => 1,
    'status' => 'active',
    'is_featured' => 1,
    'is_offer' => 0,
    'weight' => 0.320,
    'height' => 3.2,
    'width' => 5,
    'length' => 32,
]);

echo count($productIds) . " produto(s) de demonstração garantidos.\n";

// Banner de demonstração
$bannerStmt = $pdo->prepare("SELECT id FROM banners WHERE title = 'Coleção Demonstração'");
$bannerStmt->execute();
if (!$bannerStmt->fetch()) {
    $pdo->prepare(
        "INSERT INTO banners (title, subtitle, button_text, button_link, image_desktop, status, sort_order)
         VALUES ('Coleção Demonstração', 'Este banner é um exemplo - troque a imagem e o texto pelo painel admin.', 'Ver ofertas', '/ofertas', 'assets/img/demo-banner.svg', 'active', 0)"
    )->execute();
    echo "Banner de demonstração criado.\n";
}

// Popup de demonstração (fica invisível até 'Popup de ofertas' ser ativado em Funcionalidades)
$popupStmt = $pdo->prepare("SELECT id FROM popups WHERE title = 'Oferta Especial (Demonstração)'");
$popupStmt->execute();
if (!$popupStmt->fetch()) {
    $pdo->prepare(
        "INSERT INTO popups (title, text, button_text, button_link, status, delay_seconds, once_per_session, reshow_after_hours)
         VALUES ('Oferta Especial (Demonstração)', 'Até 20% OFF em modelos selecionados.', 'Ver ofertas', '/ofertas', 'active', 4, 1, 24)"
    )->execute();
    echo "Popup de demonstração criado.\n";
}

// Cupom de demonstração
$couponStmt = $pdo->prepare("SELECT id FROM coupons WHERE code = 'BEMVINDO10'");
$couponStmt->execute();
if (!$couponStmt->fetch()) {
    $pdo->prepare(
        "INSERT INTO coupons (code, description, discount_type, percentage_value, status)
         VALUES ('BEMVINDO10', 'Cupom de demonstração - 10% de desconto', 'percentage', 10, 'active')"
    )->execute();
    echo "Cupom de demonstração criado.\n";
}

// Pedidos ficticios
$existingDemoOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE customer_name LIKE '%(Demonstração)%'")->fetchColumn();
if ($existingDemoOrders === 0 && $productIds) {
    $demoOrders = [
        ['name' => 'Cliente Demonstração 1', 'status' => 'completed', 'payment_status' => 'paid'],
        ['name' => 'Cliente Demonstração 2', 'status' => 'awaiting_payment', 'payment_status' => 'awaiting_payment'],
        ['name' => 'Cliente Demonstração 3', 'status' => 'pending', 'payment_status' => 'pending'],
    ];

    $productStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');

    foreach ($demoOrders as $index => $demo) {
        $productStmt->execute(['id' => $productIds[$index % count($productIds)]]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);
        $price = $product['promo_price'] ?? $product['price'];
        $quantity = 1 + ($index % 2);
        $total = $price * $quantity;

        $pdo->prepare(
            "INSERT INTO orders (order_number, customer_name, customer_whatsapp, subtotal, discount_total, shipping_total, total,
                status, checkout_mode, payment_status, created_at)
             VALUES (:order_number, :customer_name, :whatsapp, :subtotal, 0, 0, :total, :status, 'whatsapp', :payment_status, :created_at)"
        )->execute([
            'order_number' => 'PED-DEMO-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
            'customer_name' => $demo['name'],
            'whatsapp' => '5511999990000',
            'subtotal' => $total,
            'total' => $total,
            'status' => $demo['status'],
            'payment_status' => $demo['payment_status'],
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . $index . ' days')),
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name_snapshot, price_snapshot, quantity, subtotal)
             VALUES (:order_id, :product_id, :name, :price, :quantity, :subtotal)'
        )->execute([
            'order_id' => $orderId,
            'product_id' => $product['id'],
            'name' => $product['name'],
            'price' => $price,
            'quantity' => $quantity,
            'subtotal' => $total,
        ]);
    }

    echo count($demoOrders) . " pedido(s) fictício(s) criados.\n";
}

// Movimentacoes de estoque de demonstracao
$existingMovements = (int) $pdo->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn();
if ($existingMovements === 0 && $productIds) {
    $stmt = $pdo->prepare(
        'INSERT INTO stock_movements (product_id, type, quantity, stock_before, stock_after, note, created_at)
         VALUES (:product_id, :type, :quantity, :before, :after, :note, :created_at)'
    );
    $stmt->execute([
        'product_id' => $productIds[0],
        'type' => 'entrada',
        'quantity' => 20,
        'before' => 0,
        'after' => 20,
        'note' => 'Compra inicial de estoque (Demonstração)',
        'created_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
    ]);
    echo "Movimentação de estoque de demonstração criada.\n";
}

echo "Dados de demonstração concluídos.\n";
