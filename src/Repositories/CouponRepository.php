<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CouponRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function paginate(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM coupons')->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM coupons ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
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

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findActiveByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM coupons WHERE code = :code AND status = 'active'");
        $stmt->execute(['code' => strtoupper($code)]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM coupons WHERE code = :code';
        $params = ['code' => strtoupper($code)];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetch();
    }

    public function productIds(int $couponId): array
    {
        $stmt = $this->pdo->prepare('SELECT product_id FROM coupon_products WHERE coupon_id = :id');
        $stmt->execute(['id' => $couponId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function categoryIds(int $couponId): array
    {
        $stmt = $this->pdo->prepare('SELECT category_id FROM coupon_categories WHERE coupon_id = :id');
        $stmt->execute(['id' => $couponId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function usageCount(int $couponId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = :id');
        $stmt->execute(['id' => $couponId]);

        return (int) $stmt->fetchColumn();
    }

    public function usageCountForCustomer(int $couponId, string $whatsapp): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = :id AND customer_whatsapp = :whatsapp'
        );
        $stmt->execute(['id' => $couponId, 'whatsapp' => $whatsapp]);

        return (int) $stmt->fetchColumn();
    }

    public function registerUsage(int $couponId, ?int $orderId, ?string $whatsapp): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO coupon_usages (coupon_id, order_id, customer_whatsapp) VALUES (:coupon_id, :order_id, :whatsapp)'
        );
        $stmt->execute(['coupon_id' => $couponId, 'order_id' => $orderId, 'whatsapp' => $whatsapp]);
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO coupons (code, description, discount_type, percentage_value, fixed_value,
                min_order_value, starts_at, ends_at, usage_limit, usage_limit_per_customer, status)
             VALUES (:code, :description, :discount_type, :percentage_value, :fixed_value,
                :min_order_value, :starts_at, :ends_at, :usage_limit, :usage_limit_per_customer, :status)'
        );
        $stmt->execute($this->bindParams($data));
        $id = (int) $this->pdo->lastInsertId();

        $this->syncRelations($id, $data['product_ids'] ?? [], $data['category_ids'] ?? []);

        return $id;
    }

    public function update(int $id, array $data): void
    {
        $params = $this->bindParams($data);
        $params['id'] = $id;

        $stmt = $this->pdo->prepare(
            'UPDATE coupons SET code = :code, description = :description, discount_type = :discount_type,
                percentage_value = :percentage_value, fixed_value = :fixed_value,
                min_order_value = :min_order_value, starts_at = :starts_at, ends_at = :ends_at,
                usage_limit = :usage_limit, usage_limit_per_customer = :usage_limit_per_customer, status = :status
             WHERE id = :id'
        );
        $stmt->execute($params);

        $this->syncRelations($id, $data['product_ids'] ?? [], $data['category_ids'] ?? []);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function syncRelations(int $couponId, array $productIds, array $categoryIds): void
    {
        $this->pdo->prepare('DELETE FROM coupon_products WHERE coupon_id = :id')->execute(['id' => $couponId]);
        $this->pdo->prepare('DELETE FROM coupon_categories WHERE coupon_id = :id')->execute(['id' => $couponId]);

        $prodStmt = $this->pdo->prepare('INSERT INTO coupon_products (coupon_id, product_id) VALUES (:coupon_id, :product_id)');
        foreach (array_unique(array_map('intval', $productIds)) as $productId) {
            $prodStmt->execute(['coupon_id' => $couponId, 'product_id' => $productId]);
        }

        $catStmt = $this->pdo->prepare('INSERT INTO coupon_categories (coupon_id, category_id) VALUES (:coupon_id, :category_id)');
        foreach (array_unique(array_map('intval', $categoryIds)) as $categoryId) {
            $catStmt->execute(['coupon_id' => $couponId, 'category_id' => $categoryId]);
        }
    }

    private function bindParams(array $data): array
    {
        return [
            'code' => strtoupper($data['code']),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'percentage_value' => $data['discount_type'] === 'percentage' ? ($data['percentage_value'] ?: null) : null,
            'fixed_value' => $data['discount_type'] === 'fixed' ? ($data['fixed_value'] ?: null) : null,
            'min_order_value' => $data['min_order_value'] !== '' && ($data['min_order_value'] ?? null) !== null ? $data['min_order_value'] : null,
            'starts_at' => $data['starts_at'] ?: null,
            'ends_at' => $data['ends_at'] ?: null,
            'usage_limit' => $data['usage_limit'] !== '' && ($data['usage_limit'] ?? null) !== null ? $data['usage_limit'] : null,
            'usage_limit_per_customer' => $data['usage_limit_per_customer'] !== '' && ($data['usage_limit_per_customer'] ?? null) !== null ? $data['usage_limit_per_customer'] : null,
            'status' => $data['status'] ?? 'active',
        ];
    }
}
