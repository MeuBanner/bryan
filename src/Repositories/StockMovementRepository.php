<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class StockMovementRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function log(int $productId, string $type, int $quantity, int $stockBefore, int $stockAfter, ?int $adminUserId, ?string $note): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO stock_movements (product_id, type, quantity, stock_before, stock_after, admin_user_id, note)
             VALUES (:product_id, :type, :quantity, :stock_before, :stock_after, :admin_user_id, :note)'
        );
        $stmt->execute([
            'product_id' => $productId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'admin_user_id' => $adminUserId,
            'note' => $note,
        ]);
    }

    public function paginate(int $page = 1, int $perPage = 30, ?int $productId = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = $productId ? 'WHERE sm.product_id = :product_id' : '';
        $params = $productId ? ['product_id' => $productId] : [];

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM stock_movements sm $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT sm.*, p.name AS product_name, au.name AS admin_name
             FROM stock_movements sm
             JOIN products p ON p.id = sm.product_id
             LEFT JOIN admin_users au ON au.id = sm.admin_user_id
             $where
             ORDER BY sm.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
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
            'pages' => (int) ceil($total / $perPage),
        ];
    }
}
