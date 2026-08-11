<?php

declare(strict_types=1);

namespace App\Services\Settings;

use PDO;

final class SettingsRepository
{
    /** @var array<string, array{value: mixed, type: string}>|null */
    private ?array $cache = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, array{value: mixed, type: string}> */
    private function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $rows = $this->pdo->query('SELECT `key`, value, type FROM settings')->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = [
                'value' => $this->cast($row['value'], $row['type']),
                'type' => $row['type'],
            ];
        }

        return $this->cache = $result;
    }

    private function cast(?string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => $value === '1' || $value === 'true',
            'integer' => (int) $value,
            'json' => $value !== null ? json_decode($value, true) : null,
            default => $value,
        };
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key]['value'] : $default;
    }

    public function set(string $key, mixed $value, string $type = 'string', ?string $description = null): void
    {
        $stored = match ($type) {
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'boolean' => $value ? '1' : '0',
            default => (string) $value,
        };

        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (`key`, value, type, description)
             VALUES (:key, :value, :type, :description)
             ON DUPLICATE KEY UPDATE value = VALUES(value), type = VALUES(type),
                description = COALESCE(VALUES(description), description)'
        );

        $stmt->execute([
            'key' => $key,
            'value' => $stored,
            'type' => $type,
            'description' => $description,
        ]);

        $this->cache = null;
    }
}
