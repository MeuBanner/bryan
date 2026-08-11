<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    private const PRIMARY_IMAGE_SUBQUERY = '(SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1)';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function paginateForAdmin(int $page = 1, int $perPage = 20, ?string $search = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = '';
        $params = [];

        if ($search) {
            $where = 'WHERE p.name LIKE :search OR p.sku LIKE :search OR p.internal_code LIKE :search';
            $params['search'] = "%$search%";
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products p $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name, " . self::PRIMARY_IMAGE_SUBQUERY . " AS primary_image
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

    /**
     * Catalogo publico com filtros e ordenacao.
     *
     * @param array{category_id?: int, brand?: string, search?: string, min_price?: float, max_price?: float,
     *              only_offers?: bool, only_featured?: bool, sort?: string} $filters
     */
    public function searchCatalog(array $filters = []): array
    {
        $where = ["p.status = 'active'"];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['brand'])) {
            $where[] = 'p.brand = :brand';
            $params['brand'] = $filters['brand'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :search OR p.short_description LIKE :search OR p.description LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = 'COALESCE(p.promo_price, p.price) >= :min_price';
            $params['min_price'] = $filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = 'COALESCE(p.promo_price, p.price) <= :max_price';
            $params['max_price'] = $filters['max_price'];
        }

        if (!empty($filters['only_offers'])) {
            $where[] = "p.is_offer = 1 AND (p.offer_starts_at IS NULL OR p.offer_starts_at <= NOW()) AND (p.offer_ends_at IS NULL OR p.offer_ends_at >= NOW())";
        }

        if (!empty($filters['only_featured'])) {
            $where[] = 'p.is_featured = 1';
        }

        if (!empty($filters['only_available'])) {
            $where[] = '(p.manage_stock = 0 OR p.stock_quantity > 0)';
        }

        $orderBy = match ($filters['sort'] ?? 'recent') {
            'price_asc' => 'COALESCE(p.promo_price, p.price) ASC',
            'price_desc' => 'COALESCE(p.promo_price, p.price) DESC',
            'name_asc' => 'p.name ASC',
            'best_selling' => 'p.sales_count DESC',
            default => 'p.created_at DESC',
        };

        $sql = 'SELECT p.*, c.name AS category_name, ' . self::PRIMARY_IMAGE_SUBQUERY . " AS primary_image
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY $orderBy";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findActiveForCatalog(?int $categoryId = null, ?string $search = null): array
    {
        return $this->searchCatalog(['category_id' => $categoryId, 'search' => $search]);
    }

    public function distinctBrands(): array
    {
        $stmt = $this->pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' AND status = 'active' ORDER BY brand ASC");

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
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
        $stmt = $this->pdo->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order ASC');
        $stmt->execute(['id' => $productId]);

        return $stmt->fetchAll();
    }

    public function addImage(int $productId, string $path, int $sortOrder = 0): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO product_images (product_id, path, sort_order) VALUES (:product_id, :path, :sort_order)'
        );
        $stmt->execute(['product_id' => $productId, 'path' => $path, 'sort_order' => $sortOrder]);
        $imageId = (int) $this->pdo->lastInsertId();

        $hasPrimary = $this->pdo->prepare('SELECT id FROM product_images WHERE product_id = :id AND is_primary = 1');
        $hasPrimary->execute(['id' => $productId]);
        if (!$hasPrimary->fetch()) {
            $this->setPrimaryImage($productId, $imageId);
        }

        return $imageId;
    }

    public function deleteImage(int $imageId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM product_images WHERE id = :id');
        $stmt->execute(['id' => $imageId]);
    }

    public function setPrimaryImage(int $productId, int $imageId): void
    {
        $this->pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id')
            ->execute(['product_id' => $productId]);

        $this->pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = :id AND product_id = :product_id')
            ->execute(['id' => $imageId, 'product_id' => $productId]);
    }

    public function reorderImages(int $productId, array $orderedImageIds): void
    {
        $stmt = $this->pdo->prepare('UPDATE product_images SET sort_order = :order WHERE id = :id AND product_id = :product_id');
        foreach (array_values($orderedImageIds) as $index => $imageId) {
            $stmt->execute(['order' => $index, 'id' => (int) $imageId, 'product_id' => $productId]);
        }
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, slug, description, short_description, price, promo_price, sku,
                internal_code, brand, model, material, stock_quantity, min_stock, manage_stock, status,
                is_featured, is_offer, offer_starts_at, offer_ends_at, weight, height, width, length)
             VALUES (:category_id, :name, :slug, :description, :short_description, :price, :promo_price, :sku,
                :internal_code, :brand, :model, :material, :stock_quantity, :min_stock, :manage_stock, :status,
                :is_featured, :is_offer, :offer_starts_at, :offer_ends_at, :weight, :height, :width, :length)'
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
                description = :description, short_description = :short_description,
                price = :price, promo_price = :promo_price, sku = :sku, internal_code = :internal_code,
                brand = :brand, model = :model, material = :material,
                stock_quantity = :stock_quantity, min_stock = :min_stock, manage_stock = :manage_stock, status = :status,
                is_featured = :is_featured, is_offer = :is_offer, offer_starts_at = :offer_starts_at, offer_ends_at = :offer_ends_at,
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

    public function setStock(int $id, int $quantity): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET stock_quantity = :qty WHERE id = :id');
        $stmt->execute(['id' => $id, 'qty' => max(0, $quantity)]);
    }

    public function updateOfferFields(int $id, ?float $promoPrice, bool $isOffer, ?string $startsAt, ?string $endsAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET promo_price = :promo_price, is_offer = :is_offer, offer_starts_at = :starts_at, offer_ends_at = :ends_at
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'promo_price' => $promoPrice,
            'is_offer' => $isOffer ? 1 : 0,
            'starts_at' => $startsAt ?: null,
            'ends_at' => $endsAt ?: null,
        ]);
    }

    public function incrementSales(int $id, int $quantity): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET sales_count = sales_count + :qty WHERE id = :id');
        $stmt->execute(['id' => $id, 'qty' => $quantity]);
    }

    public function lowStock(): array
    {
        $sql = 'SELECT p.*, c.name AS category_name FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.manage_stock = 1 AND p.stock_quantity > 0 AND p.stock_quantity <= p.min_stock
                ORDER BY p.stock_quantity ASC';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function outOfStock(): array
    {
        $sql = "SELECT p.*, c.name AS category_name FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.manage_stock = 1 AND p.stock_quantity <= 0
                ORDER BY p.name ASC";

        return $this->pdo->query($sql)->fetchAll();
    }

    public function findFeatured(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, ' . self::PRIMARY_IMAGE_SUBQUERY . " AS primary_image
             FROM products p WHERE p.status = 'active' AND p.is_featured = 1
             ORDER BY p.created_at DESC LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findOffers(): array
    {
        return $this->searchCatalog(['only_offers' => true]);
    }

    public function relatedTo(array $product, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, ' . self::PRIMARY_IMAGE_SUBQUERY . " AS primary_image
             FROM products p
             WHERE p.status = 'active' AND p.id != :id AND p.category_id <=> :category_id
             ORDER BY p.created_at DESC LIMIT :limit"
        );
        $stmt->bindValue(':id', $product['id'], PDO::PARAM_INT);
        if ($product['category_id'] === null) {
            $stmt->bindValue(':category_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':category_id', $product['category_id'], PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function bestSelling(int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.sales_count > 0
             ORDER BY p.sales_count DESC LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    private function bindParams(array $data): array
    {
        return [
            'category_id' => $data['category_id'] ?: null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'price' => $data['price'] ?? 0,
            'promo_price' => $this->nullable($data['promo_price'] ?? null),
            'sku' => $data['sku'] ?? null,
            'internal_code' => $data['internal_code'] ?? null,
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'material' => $data['material'] ?? null,
            'stock_quantity' => $data['stock_quantity'] ?? 0,
            'min_stock' => $data['min_stock'] ?? 0,
            'manage_stock' => !empty($data['manage_stock']) ? 1 : 0,
            'status' => $data['status'] ?? 'active',
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'is_offer' => !empty($data['is_offer']) ? 1 : 0,
            'offer_starts_at' => $this->nullable($data['offer_starts_at'] ?? null),
            'offer_ends_at' => $this->nullable($data['offer_ends_at'] ?? null),
            'weight' => $this->nullable($data['weight'] ?? null),
            'height' => $this->nullable($data['height'] ?? null),
            'width' => $this->nullable($data['width'] ?? null),
            'length' => $this->nullable($data['length'] ?? null),
        ];
    }

    private function nullable(mixed $value): mixed
    {
        return $value === '' || $value === null ? null : $value;
    }
}
