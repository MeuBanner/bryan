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

if (!function_exists('current_path')) {
    /** Caminho da requisicao atual sem o base_path e sem query string, usado pelo menu do admin para saber qual item/grupo esta ativo. */
    function current_path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $prefix = base_path_prefix();

        if ($prefix !== '' && str_starts_with($uri, $prefix)) {
            $uri = substr($uri, strlen($prefix));
        }

        return '/' . ltrim($uri, '/');
    }
}

if (!function_exists('footer_categories')) {
    function footer_categories(int $limit = 6): array
    {
        $categories = App::container()->get(\App\Repositories\CategoryRepository::class)->all(onlyActive: true);

        return array_slice($categories, 0, $limit);
    }
}

if (!function_exists('active_popup')) {
    function active_popup(): ?array
    {
        return App::container()->get(\App\Repositories\PopupRepository::class)->currentActive();
    }
}

if (!function_exists('product_is_new')) {
    function product_is_new(array $product, int $days = 14): bool
    {
        if (empty($product['created_at'])) {
            return false;
        }

        return (new DateTimeImmutable($product['created_at'])) >= (new DateTimeImmutable("-{$days} days"));
    }
}

if (!function_exists('product_is_low_stock')) {
    function product_is_low_stock(array $product): bool
    {
        if (empty($product['manage_stock'])) {
            return false;
        }

        $stock = (int) ($product['stock_quantity'] ?? 0);
        $min = (int) ($product['min_stock'] ?? 0);

        return $stock > 0 && $stock <= max(1, $min);
    }
}

if (!function_exists('product_is_on_offer')) {
    function product_is_on_offer(array $product): bool
    {
        if (empty($product['is_offer']) || $product['promo_price'] === null) {
            return false;
        }

        $now = new DateTimeImmutable();

        if (!empty($product['offer_starts_at']) && $now < new DateTimeImmutable($product['offer_starts_at'])) {
            return false;
        }

        if (!empty($product['offer_ends_at']) && $now > new DateTimeImmutable($product['offer_ends_at'])) {
            return false;
        }

        return true;
    }
}

if (!function_exists('order_number_generate')) {
    function order_number_generate(int $sequenceToday = 0): string
    {
        return sprintf('PED-%s-%04d', date('Ymd'), $sequenceToday + 1);
    }
}

if (!function_exists('uploads_dir')) {
    function uploads_dir(string $subfolder = 'products'): string
    {
        $root = App::container()->get('settings')['root_dir'];
        $dir = $root . '/uploads/' . trim($subfolder, '/');

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }
}

if (!function_exists('cart_token_generate')) {
    function cart_token_generate(): string
    {
        return bin2hex(random_bytes(20));
    }
}

if (!function_exists('admin_role')) {
    function admin_role(): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        return $_SESSION['admin_role'] ?? null;
    }
}

if (!function_exists('admin_can')) {
    function admin_can(string $module): bool
    {
        return \App\Support\Roles::can(admin_role(), $module);
    }
}

if (!function_exists('role_label')) {
    function role_label(string $role): string
    {
        return \App\Support\Roles::label($role);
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
