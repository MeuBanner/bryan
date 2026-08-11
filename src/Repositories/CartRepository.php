<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CartRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM carts WHERE cart_token = :token');
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM carts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(string $token): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO carts (cart_token, status, last_activity_at) VALUES (:token, 'active', NOW())"
        );
        $stmt->execute(['token' => $token]);

        return (int) $this->pdo->lastInsertId();
    }

    public function items(int $cartId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ci.*, p.slug AS product_slug, p.status AS product_status,
                    p.stock_quantity AS product_stock, p.manage_stock AS product_manage_stock,
                    p.price AS product_current_price, p.promo_price AS product_current_promo_price,
                    (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS product_image
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = :cart_id
             ORDER BY ci.created_at ASC'
        );
        $stmt->execute(['cart_id' => $cartId]);

        return $stmt->fetchAll();
    }

    public function findItem(int $cartId, int $productId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id');
        $stmt->execute(['cart_id' => $cartId, 'product_id' => $productId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function addItem(int $cartId, int $productId, string $name, float $price, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, product_name_snapshot, price_snapshot, quantity)
             VALUES (:cart_id, :product_id, :name, :price, :quantity)'
        );
        $stmt->execute([
            'cart_id' => $cartId,
            'product_id' => $productId,
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
        ]);
    }

    public function updateItemQuantity(int $itemId, int $quantity): void
    {
        $stmt = $this->pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE id = :id');
        $stmt->execute(['id' => $itemId, 'quantity' => $quantity]);
    }

    public function removeItem(int $itemId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE id = :id');
        $stmt->execute(['id' => $itemId]);
    }

    public function clearItems(int $cartId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart_id');
        $stmt->execute(['cart_id' => $cartId]);
    }

    public function updateTotals(int $cartId, float $subtotal, float $discountTotal, float $shippingTotal, float $total, ?int $couponId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE carts SET subtotal = :subtotal, discount_total = :discount_total,
                shipping_total = :shipping_total, total = :total, coupon_id = :coupon_id,
                last_activity_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $cartId,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'shipping_total' => $shippingTotal,
            'total' => $total,
            'coupon_id' => $couponId,
        ]);
    }

    public function updateCustomerData(int $cartId, ?string $name, ?string $whatsapp, ?string $email, ?string $note): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE carts SET customer_name = :name, customer_whatsapp = :whatsapp,
                customer_email = :email, customer_note = :note, last_activity_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $cartId,
            'name' => $name,
            'whatsapp' => $whatsapp,
            'email' => $email,
            'note' => $note,
        ]);
    }

    public function markStatus(int $cartId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE carts SET status = :status WHERE id = :id');
        $stmt->execute(['id' => $cartId, 'status' => $status]);
    }

    public function findAbandonedCandidates(int $thresholdHours): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.* FROM carts c
             WHERE c.status = 'active'
               AND c.last_activity_at < DATE_SUB(NOW(), INTERVAL :hours HOUR)
               AND EXISTS (SELECT 1 FROM cart_items ci WHERE ci.cart_id = c.id)"
        );
        $stmt->execute(['hours' => $thresholdHours]);

        return $stmt->fetchAll();
    }

    public function listAbandoned(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);

        $total = (int) $this->pdo->query("SELECT COUNT(*) FROM carts WHERE status = 'abandoned'")->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM carts WHERE status = 'abandoned' ORDER BY last_activity_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => (int) ceil($total / $perPage),
        ];
    }
}
