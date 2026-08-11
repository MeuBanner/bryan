<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\App;
use App\Support\Crypto;
use PDO;

final class PaymentGatewaySettingsRepository
{
    private readonly string $appKey;

    public function __construct(private readonly PDO $pdo)
    {
        $this->appKey = (string) App::container()->get('settings')['app']['key'];
    }

    public function find(string $gateway): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payment_gateway_settings WHERE gateway = :gateway');
        $stmt->execute(['gateway' => $gateway]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $row['access_token'] = Crypto::decrypt($row['access_token_encrypted'], $this->appKey);
        $row['extra'] = $row['extra'] ? json_decode($row['extra'], true) : [];

        return $row;
    }

    public function save(string $gateway, string $environment, ?string $accessToken, ?string $publicKey, array $extra, bool $isActive): void
    {
        $encrypted = $accessToken !== null && $accessToken !== ''
            ? Crypto::encrypt($accessToken, $this->appKey)
            : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO payment_gateway_settings (gateway, environment, access_token_encrypted, public_key, extra, is_active)
             VALUES (:gateway, :environment, :token, :public_key, :extra, :is_active)
             ON DUPLICATE KEY UPDATE
                environment = VALUES(environment),
                access_token_encrypted = COALESCE(VALUES(access_token_encrypted), access_token_encrypted),
                public_key = VALUES(public_key),
                extra = VALUES(extra),
                is_active = VALUES(is_active)'
        );

        $stmt->execute([
            'gateway' => $gateway,
            'environment' => $environment,
            'token' => $encrypted,
            'public_key' => $publicKey,
            'extra' => json_encode($extra, JSON_UNESCAPED_UNICODE),
            'is_active' => $isActive ? 1 : 0,
        ]);
    }
}
