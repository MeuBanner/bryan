<?php

declare(strict_types=1);

use App\Services\Settings\FeatureManager;
use App\Services\Settings\SettingsRepository;
use App\Support\Database;
use Psr\Container\ContainerInterface;
use Slim\Views\Twig as SlimTwig;
use Twig\TwigFilter;
use Twig\TwigFunction;

return [
    'settings' => fn () => require __DIR__ . '/settings.php',

    'base_path' => function (ContainerInterface $c) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = str_replace('\\', '/', dirname($script));

        return $base === '/' ? '' : rtrim($base, '/');
    },

    PDO::class => function (ContainerInterface $c) {
        $settings = $c->get('settings');

        return Database::connect($settings['db']);
    },

    SettingsRepository::class => fn (ContainerInterface $c) => new SettingsRepository($c->get(PDO::class)),

    FeatureManager::class => fn (ContainerInterface $c) => new FeatureManager($c->get(SettingsRepository::class)),

    SlimTwig::class => function (ContainerInterface $c) {
        $settings = $c->get('settings');

        $twig = SlimTwig::create($settings['twig']['path'], [
            'cache' => $settings['twig']['cache'],
            'debug' => $settings['app']['debug'],
        ]);

        $env = $twig->getEnvironment();
        $env->addGlobal('base_path', $c->get('base_path'));

        $env->addFunction(new TwigFunction('featureEnabled', 'featureEnabled'));
        $env->addFunction(new TwigFunction('setting', 'setting'));
        $env->addFunction(new TwigFunction('base_url', 'base_url'));
        $env->addFunction(new TwigFunction('current_path', 'current_path'));
        $env->addFunction(new TwigFunction('csrf_token', 'csrf_token'));
        $env->addFunction(new TwigFunction('cart_count', 'cart_count'));
        $env->addFunction(new TwigFunction('admin_can', 'admin_can'));
        $env->addFunction(new TwigFunction('admin_role', 'admin_role'));
        $env->addFunction(new TwigFunction('role_label', 'role_label'));
        $env->addFunction(new TwigFunction('product_is_new', 'product_is_new'));
        $env->addFunction(new TwigFunction('product_is_low_stock', 'product_is_low_stock'));
        $env->addFunction(new TwigFunction('product_is_on_offer', 'product_is_on_offer'));
        $env->addFunction(new TwigFunction('footer_categories', 'footer_categories'));
        $env->addFunction(new TwigFunction('active_popup', 'active_popup'));
        $env->addFilter(new TwigFilter('money', 'money'));

        return $twig;
    },
];
