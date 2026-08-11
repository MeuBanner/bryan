<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AdminUserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM admin_users WHERE email = :email AND status = 'active'");
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM admin_users WHERE email = :email';
        $params = ['email' => $email];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetch();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM admin_users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, email, role, status, created_at FROM admin_users ORDER BY name ASC')->fetchAll();
    }

    public function create(string $name, string $email, string $password, string $role): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO admin_users (name, email, password_hash, role, status) VALUES (:name, :email, :hash, :role, :status)'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'status' => 'active',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $email, string $role, string $status, ?string $password = null): void
    {
        if ($password) {
            $stmt = $this->pdo->prepare(
                'UPDATE admin_users SET name = :name, email = :email, role = :role, status = :status, password_hash = :hash WHERE id = :id'
            );
            $stmt->execute([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'status' => $status,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE admin_users SET name = :name, email = :email, role = :role, status = :status WHERE id = :id'
        );
        $stmt->execute(['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role, 'status' => $status]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM admin_users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countSuperAdmins(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM admin_users WHERE role = 'super_admin' AND status = 'active'")->fetchColumn();
    }
}
