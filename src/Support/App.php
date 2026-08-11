<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Container\ContainerInterface;

final class App
{
    private static ?ContainerInterface $container = null;

    public static function setContainer(ContainerInterface $container): void
    {
        self::$container = $container;
    }

    public static function container(): ContainerInterface
    {
        if (self::$container === null) {
            throw new \RuntimeException('Container ainda não foi inicializado.');
        }

        return self::$container;
    }
}
