<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Settings\FeatureManager;
use App\Support\App;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Views\Twig;

final class MaintenanceModeMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        /** @var FeatureManager $features */
        $features = App::container()->get(FeatureManager::class);

        if ((bool) $features->setting('store_open', true)) {
            return $handler->handle($request);
        }

        /** @var Twig $view */
        $view = App::container()->get(Twig::class);
        $response = new \Slim\Psr7\Response(503);

        return $view->render($response, 'site/maintenance.twig', [
            'message' => $features->setting('maintenance_message', 'Estamos em manutenção. Voltamos em breve!'),
        ]);
    }
}
