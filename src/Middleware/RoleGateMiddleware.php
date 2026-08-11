<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Roles;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

final class RoleGateMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $module)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $role = $_SESSION['admin_role'] ?? null;

        if (!Roles::can($role, $this->module)) {
            flash_set('error', 'Seu perfil não tem acesso a esta área.');

            return (new \Slim\Psr7\Response())->withHeader('Location', base_url('/admin'))->withStatus(302);
        }

        return $handler->handle($request);
    }
}
