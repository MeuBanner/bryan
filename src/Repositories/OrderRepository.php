<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function countCreatedToday(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()')->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (order_number, customer_id, customer_name, customer_whatsapp, customer_email,
                customer_note, subtotal, discount_total, shipping_total, total, coupon_id, shipping_method,
                shipping_address, status, checkout_mode, payment_method, payment_status)
             VALUES (:order_number, :customer_id, :customer_name, :customer_whatsapp, :customer_email,
                :customer_note, :subtotal, :discount_total, :shipping_total, :total, :coupon_id, :shipping_method,
                :shipping_address, :status, :checkout_mode, :payment_method, :payment_status)'
        );
        $stmt->execute([
            'order_number' => $data['order_number'],
            'customer_id' => $data['customer_id'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
            'customer_whatsapp' => $data['customer_whatsapp'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'customer_note' => $data['customer_note'] ?? null,
            'subtotal' => $data['subtotal'],
            'discount_total' => $data['discount_total'],
            'shipping_total' => $data['shipping_total'],
            'total' => $data['total'],
            'coupon_id' => $data['coupon_id'] ?? null,
            'shipping_method' => $data['shipping_method'] ?? null,
            'shipping_address' => isset($data['shipping_address']) ? json_encode($data['shipping_address'], JSON_UNESCAPED_UNICODE) : null,
            'status' => $data['status'] ?? 'pending',
            'checkout_mode' => $data['checkout_mode'] ?? 'whatsapp',
            'payment_method' => $data['payment_method'] ?? null,
            'payment_status' => $data['payment_status'] ?? 'pending',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function addItem(int $orderId, int $productId, string $name, float $price, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name_snapshot, price_snapshot, quantity, subtotal)
             VALUES (:order_id, :product_id, :name, :price, :quantity, :subtotal)'
        );
        $stmt->execute([
            'order_id' => $orderId,
            'product_id' => $productId,
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
            'subtotal' => $price * $quantity,
        ]);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByNumber(string $number): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_number = :number');
        $stmt->execute(['number' => $number]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = :id');
        $stmt->execute(['id' => $orderId]);

        return $stmt->fetchAll();
    }

    public function paginate(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM orders ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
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

    public function updateStatus(int $id, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute(['id' => $id, 'status' => $status]);
    }

    public function findBetween(string $fromDate, string $toDate): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM orders WHERE DATE(created_at) BETWEEN :from AND :to ORDER BY created_at DESC'
        );
        $stmt->execute(['from' => $fromDate, 'to' => $toDate]);

        return $stmt->fetchAll();
    }

    public function salesTotalsByDay(string $fromDate, string $toDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders_count, SUM(total) AS total
             FROM orders
             WHERE DATE(created_at) BETWEEN :from AND :to AND status != 'cancelled'
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        $stmt->execute(['from' => $fromDate, 'to' => $toDate]);

        return $stmt->fetchAll();
    }

    public function topProducts(string $fromDate, string $toDate, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT oi.product_name_snapshot AS name, SUM(oi.quantity) AS quantity, SUM(oi.subtotal) AS total
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE DATE(o.created_at) BETWEEN :from AND :to AND o.status != 'cancelled'
             GROUP BY oi.product_name_snapshot
             ORDER BY quantity DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':from', $fromDate);
        $stmt->bindValue(':to', $toDate);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
