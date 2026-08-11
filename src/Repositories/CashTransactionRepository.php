<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CashTransactionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function paginate(int $page = 1, int $perPage = 30, ?string $type = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = $type ? 'WHERE type = :type' : '';
        $params = $type ? ['type' => $type] : [];

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cash_transactions $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM cash_transactions $where ORDER BY transaction_date DESC, id DESC LIMIT :limit OFFSET :offset"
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

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM cash_transactions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cash_transactions (type, category, description, amount, transaction_date, payment_method, status, note, order_id, admin_user_id)
             VALUES (:type, :category, :description, :amount, :transaction_date, :payment_method, :status, :note, :order_id, :admin_user_id)'
        );
        $stmt->execute($this->bindParams($data));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $params = $this->bindParams($data);
        $params['id'] = $id;

        $stmt = $this->pdo->prepare(
            'UPDATE cash_transactions SET type = :type, category = :category, description = :description,
                amount = :amount, transaction_date = :transaction_date, payment_method = :payment_method,
                status = :status, note = :note
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM cash_transactions WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** @return array{income: float, expense: float, balance: float} */
    public function totals(?string $fromDate = null, ?string $toDate = null): array
    {
        $where = [];
        $params = [];

        if ($fromDate) {
            $where[] = 'transaction_date >= :from';
            $params['from'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 'transaction_date <= :to';
            $params['to'] = $toDate;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare(
            "SELECT type, SUM(amount) AS total FROM cash_transactions $whereSql GROUP BY type"
        );
        $stmt->execute($params);

        $income = 0.0;
        $expense = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            if ($row['type'] === 'entrada') {
                $income = (float) $row['total'];
            } else {
                $expense = (float) $row['total'];
            }
        }

        return ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense];
    }

    public function existsForOrder(int $orderId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM cash_transactions WHERE order_id = :order_id');
        $stmt->execute(['order_id' => $orderId]);

        return (bool) $stmt->fetch();
    }

    private function bindParams(array $data): array
    {
        return [
            'type' => $data['type'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'payment_method' => $data['payment_method'] ?: null,
            'status' => $data['status'] ?? 'confirmed',
            'note' => $data['note'] ?: null,
            'order_id' => $data['order_id'] ?? null,
            'admin_user_id' => $data['admin_user_id'] ?? null,
        ];
    }
}
