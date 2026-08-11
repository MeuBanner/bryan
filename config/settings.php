<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$root = dirname(__DIR__);

if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->load();
}

date_default_timezone_set('America/Sao_Paulo');

$debug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN);

return [
    'root_dir' => $root,
    'app' => [
        'env' => $_ENV['APP_ENV'] ?? 'production',
        'debug' => $debug,
        'key' => $_ENV['APP_KEY'] ?? '',
    ],
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'name' => $_ENV['DB_NAME'] ?? 'projeto_facas',
        'user' => $_ENV['DB_USER'] ?? 'root',
        'pass' => $_ENV['DB_PASS'] ?? '',
        'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    ],
    'twig' => [
        'path' => $root . '/templates',
        'cache' => false,
    ],
];
