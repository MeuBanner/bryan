<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CustomerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByWhatsapp(string $whatsapp): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE whatsapp = :whatsapp ORDER BY id DESC LIMIT 1');
        $stmt->execute(['whatsapp' => $whatsapp]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(?string $name, ?string $whatsapp, ?string $email): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO customers (name, whatsapp, email) VALUES (:name, :whatsapp, :email)'
        );
        $stmt->execute(['name' => $name, 'whatsapp' => $whatsapp, 'email' => $email]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findOrCreate(?string $name, ?string $whatsapp, ?string $email): ?int
    {
        if (!$whatsapp && !$email) {
            return null;
        }

        if ($whatsapp) {
            $existing = $this->findByWhatsapp($whatsapp);
            if ($existing) {
                return (int) $existing['id'];
            }
        }

        return $this->create($name, $whatsapp, $email);
    }
}
