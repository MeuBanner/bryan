<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function paginateForAdmin(int $page = 1, int $perPage = 20, ?string $search = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = '';
        $params = [];

        if ($search) {
            $where = 'WHERE p.name LIKE :search OR p.sku LIKE :search';
            $params['search'] = "%$search%";
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products p $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name,
                    (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                $where
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int) ceil($total / $perPage),
        ];
    }

    public function findActiveForCatalog(?int $categoryId = null, ?string $search = null): array
    {
        $where = ["status = 'active'"];
        $params = [];

        if ($categoryId !== null) {
            $where[] = 'category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($search) {
            $where[] = 'name LIKE :search';
            $params['search'] = "%$search%";
        }

        $sql = 'SELECT p.*,
                    (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
                FROM products p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE slug = :slug AND status = 'active'");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM products WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetch();
    }

    public function images(int $productId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY sort_order ASC');
        $stmt->execute(['id' => $productId]);

        return $stmt->fetchAll();
    }

    public function addImage(int $productId, string $path, int $sortOrder = 0): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO product_images (product_id, path, sort_order) VALUES (:product_id, :path, :sort_order)'
        );
        $stmt->execute(['product_id' => $productId, 'path' => $path, 'sort_order' => $sortOrder]);
    }

    public function deleteImage(int $imageId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM product_images WHERE id = :id');
        $stmt->execute(['id' => $imageId]);
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, slug, description, price, promo_price, sku,
                stock_quantity, manage_stock, status, weight, height, width, length)
             VALUES (:category_id, :name, :slug, :description, :price, :promo_price, :sku,
                :stock_quantity, :manage_stock, :status, :weight, :height, :width, :length)'
        );
        $stmt->execute($this->bindParams($data));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $params = $this->bindParams($data);
        $params['id'] = $id;

        $stmt = $this->pdo->prepare(
            'UPDATE products SET category_id = :category_id, name = :name, slug = :slug,
                description = :description, price = :price, promo_price = :promo_price, sku = :sku,
                stock_quantity = :stock_quantity, manage_stock = :manage_stock, status = :status,
                weight = :weight, height = :height, width = :width, length = :length
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function decrementStock(int $id, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE products SET stock_quantity = GREATEST(stock_quantity - :qty, 0)
             WHERE id = :id AND manage_stock = 1"
        );
        $stmt->execute(['id' => $id, 'qty' => $quantity]);
    }

    private function bindParams(array $data): array
    {
        return [
            'category_id' => $data['category_id'] ?: null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? 0,
            'promo_price' => $data['promo_price'] !== '' && ($data['promo_price'] ?? null) !== null ? $data['promo_price'] : null,
            'sku' => $data['sku'] ?? null,
            'stock_quantity' => $data['stock_quantity'] ?? 0,
            'manage_stock' => !empty($data['manage_stock']) ? 1 : 0,
            'status' => $data['status'] ?? 'active',
            'weight' => $data['weight'] !== '' && ($data['weight'] ?? null) !== null ? $data['weight'] : null,
            'height' => $data['height'] !== '' && ($data['height'] ?? null) !== null ? $data['height'] : null,
            'width' => $data['width'] !== '' && ($data['width'] ?? null) !== null ? $data['width'] : null,
            'length' => $data['length'] !== '' && ($data['length'] ?? null) !== null ? $data['length'] : null,
        ];
    }
}
