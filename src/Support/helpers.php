<?php

declare(strict_types=1);

use App\Services\Settings\FeatureManager;
use App\Support\App;

if (!function_exists('featureEnabled')) {
    function featureEnabled(string $key): bool
    {
        return App::container()->get(FeatureManager::class)->isEnabled($key);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return App::container()->get(FeatureManager::class)->setting($key, $default);
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $value): string
    {
        $value = (float) ($value ?? 0);

        return 'R$ ' . number_format($value, 2, ',', '.');
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = trim($text);
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = str_replace(["'", '`', '^', '"'], '', $text);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return $text === '' ? bin2hex(random_bytes(4)) : $text;
    }
}

if (!function_exists('base_path_prefix')) {
    function base_path_prefix(): string
    {
        return (string) (App::container()->get('base_path') ?? '');
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $prefix = base_path_prefix();
        $path = '/' . ltrim($path, '/');

        return rtrim($prefix, '/') . $path;
    }
}

if (!function_exists('order_number_generate')) {
    function order_number_generate(): string
    {
        return date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }
}

if (!function_exists('uploads_dir')) {
    function uploads_dir(): string
    {
        $root = App::container()->get('settings')['root_dir'];

        return $root . '/uploads/products';
    }
}

if (!function_exists('cart_token_generate')) {
    function cart_token_generate(): string
    {
        return bin2hex(random_bytes(20));
    }
}

if (!function_exists('cart_count')) {
    function cart_count(): int
    {
        $token = $_COOKIE['cart_token'] ?? null;

        if (!$token) {
            return 0;
        }

        $carts = App::container()->get(\App\Repositories\CartRepository::class);
        $cart = $carts->findByToken($token);

        if (!$cart) {
            return 0;
        }

        return (int) array_sum(array_column($carts->items((int) $cart['id']), 'quantity'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
    }
}

if (!function_exists('flash_set')) {
    function flash_set(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_pull')) {
    function flash_pull(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $messages;
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
