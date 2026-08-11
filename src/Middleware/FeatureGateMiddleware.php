<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Settings\FeatureManager;
use App\Support\App;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/** Bloqueia (404) uma rota inteira quando a funcionalidade associada está desativada. */
final class FeatureGateMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $featureKey)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        /** @var FeatureManager $features */
        $features = App::container()->get(FeatureManager::class);

        if (!$features->isEnabled($this->featureKey)) {
            return (new \Slim\Psr7\Response())->withStatus(404);
        }

        return $handler->handle($request);
    }
}
