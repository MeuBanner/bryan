<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BannerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM banners ORDER BY sort_order ASC, id ASC')->fetchAll();
    }

    public function activeForDisplay(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM banners
             WHERE status = 'active'
                AND (starts_at IS NULL OR starts_at <= NOW())
                AND (ends_at IS NULL OR ends_at >= NOW())
             ORDER BY sort_order ASC, id ASC"
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM banners WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO banners (title, subtitle, button_text, button_link, image_desktop, image_mobile, status, sort_order, starts_at, ends_at)
             VALUES (:title, :subtitle, :button_text, :button_link, :image_desktop, :image_mobile, :status, :sort_order, :starts_at, :ends_at)'
        );
        $stmt->execute($this->bindParams($data));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $params = $this->bindParams($data);
        $params['id'] = $id;

        $stmt = $this->pdo->prepare(
            'UPDATE banners SET title = :title, subtitle = :subtitle, button_text = :button_text,
                button_link = :button_link, image_desktop = :image_desktop, image_mobile = :image_mobile,
                status = :status, sort_order = :sort_order, starts_at = :starts_at, ends_at = :ends_at
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM banners WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function bindParams(array $data): array
    {
        return [
            'title' => $data['title'] ?: null,
            'subtitle' => $data['subtitle'] ?: null,
            'button_text' => $data['button_text'] ?: null,
            'button_link' => $data['button_link'] ?: null,
            'image_desktop' => $data['image_desktop'],
            'image_mobile' => $data['image_mobile'] ?: null,
            'status' => $data['status'] ?? 'active',
            'sort_order' => $data['sort_order'] ?? 0,
            'starts_at' => $data['starts_at'] ?: null,
            'ends_at' => $data['ends_at'] ?: null,
        ];
    }
}
