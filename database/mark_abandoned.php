<?php

declare(strict_types=1);

// Executar periodicamente via cron/tarefa agendada:
//   php database/mark_abandoned.php
// Marca como "abandonado" os carrinhos ativos sem atividade além do limite configurado
// em Admin > Configurações > Funcionalidades > Recuperação de carrinho.

use App\Modules\abandoned_cart\AbandonedCartService;
use App\Support\App as AppRegistry;
use DI\ContainerBuilder;

require dirname(__DIR__) . '/vendor/autoload.php';

$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions(dirname(__DIR__) . '/config/dependencies.php');
$container = $containerBuilder->build();

AppRegistry::setContainer($container);

$count = $container->get(AbandonedCartService::class)->markAbandonedCarts();

echo "$count carrinho(s) marcado(s) como abandonado.\n";
