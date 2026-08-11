<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Mapa de permissoes por perfil administrativo. super_admin sempre tem acesso total;
 * os demais perfis so enxergam/alteram os modulos listados aqui.
 */
final class Roles
{
    private const MAP = [
        'admin' => ['dashboard', 'products', 'categories', 'orders', 'coupons', 'stock', 'banners', 'offers', 'popups', 'cash_flow', 'reports', 'settings', 'abandoned_carts'],
        'estoque' => ['dashboard', 'products', 'categories', 'stock'],
        'vendas' => ['dashboard', 'orders', 'coupons', 'reports', 'abandoned_carts'],
    ];

    public static function can(?string $role, string $module): bool
    {
        if ($role === 'super_admin') {
            return true;
        }

        return in_array($module, self::MAP[$role] ?? [], true);
    }

    public static function label(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Administrador',
            'admin' => 'Administrador',
            'estoque' => 'Estoque',
            'vendas' => 'Vendas',
            default => $role,
        };
    }

    public static function all(): array
    {
        return ['super_admin', 'admin', 'estoque', 'vendas'];
    }
}
