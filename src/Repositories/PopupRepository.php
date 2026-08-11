<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PopupRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM popups ORDER BY created_at DESC')->fetchAll();
    }

    public function currentActive(): ?array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM popups
             WHERE status = 'active'
                AND (starts_at IS NULL OR starts_at <= NOW())
                AND (ends_at IS NULL OR ends_at >= NOW())
             ORDER BY created_at DESC LIMIT 1"
        );
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM popups WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO popups (title, text, image, button_text, button_link, status, starts_at, ends_at, delay_seconds, once_per_session, reshow_after_hours)
             VALUES (:title, :text, :image, :button_text, :button_link, :status, :starts_at, :ends_at, :delay_seconds, :once_per_session, :reshow_after_hours)'
        );
        $stmt->execute($this->bindParams($data));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $params = $this->bindParams($data);
        $params['id'] = $id;

        $stmt = $this->pdo->prepare(
            'UPDATE popups SET title = :title, text = :text, image = :image, button_text = :button_text,
                button_link = :button_link, status = :status, starts_at = :starts_at, ends_at = :ends_at,
                delay_seconds = :delay_seconds, once_per_session = :once_per_session, reshow_after_hours = :reshow_after_hours
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM popups WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function bindParams(array $data): array
    {
        return [
            'title' => $data['title'] ?: null,
            'text' => $data['text'] ?: null,
            'image' => $data['image'] ?: null,
            'button_text' => $data['button_text'] ?: null,
            'button_link' => $data['button_link'] ?: null,
            'status' => $data['status'] ?? 'active',
            'starts_at' => $data['starts_at'] ?: null,
            'ends_at' => $data['ends_at'] ?: null,
            'delay_seconds' => $data['delay_seconds'] ?? 3,
            'once_per_session' => !empty($data['once_per_session']) ? 1 : 0,
            'reshow_after_hours' => $data['reshow_after_hours'] ?? 24,
        ];
    }
}
