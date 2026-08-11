<?php

declare(strict_types=1);

use App\Support\App as AppRegistry;
use DI\ContainerBuilder;
use Slim\Factory\AppFactory;
use Slim\Views\TwigMiddleware;
use Slim\Views\Twig as SlimTwig;

require __DIR__ . '/vendor/autoload.php';

// Servidor embutido do PHP (uso local/testes) nao serve arquivos estaticos automaticamente
// quando um router script e informado - o Apache em producao ja faz isso via .htaccess.
if (PHP_SAPI === 'cli-server') {
    $requestedPath = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $filePath = __DIR__ . $requestedPath;
    $isPublicAsset = preg_match('#^/(assets|uploads)/#', $requestedPath) === 1;
    if ($isPublicAsset && is_file($filePath)) {
        return false;
    }
}

session_start();

$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions(__DIR__ . '/config/dependencies.php');
$container = $containerBuilder->build();

AppRegistry::setContainer($container);

AppFactory::setContainer($container);
$app = AppFactory::create();

$app->setBasePath($container->get('base_path'));

$appSettings = $container->get('settings')['app'];

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(TwigMiddleware::create($app, $container->get(SlimTwig::class)));

$errorMiddleware = $app->addErrorMiddleware($appSettings['debug'], true, true);

(require __DIR__ . '/routes/web.php')($app);
(require __DIR__ . '/routes/admin.php')($app);

$app->run();
