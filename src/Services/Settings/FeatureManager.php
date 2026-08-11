<?php

declare(strict_types=1);

namespace App\Services\Settings;

final class FeatureManager
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function isEnabled(string $key): bool
    {
        return (bool) $this->settings->get($key, false);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings->get($key, $default);
    }

    public function setEnabled(string $key, bool $enabled): void
    {
        $this->settings->set($key, $enabled, 'boolean');
    }

    public function set(string $key, mixed $value, string $type = 'string'): void
    {
        $this->settings->set($key, $value, $type);
    }
}
