<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Repositories\AdminUserRepository;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminAuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly AdminUserRepository $admins,
    ) {
    }

    public function process(Request $request, Handler $handler): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['admin_user_id'])) {
            return $this->redirectToLogin();
        }

        // Sessoes criadas antes do sistema de perfis (ou sem admin_role por qualquer motivo)
        // se autocorrigem aqui, em vez de deixar o menu do admin aparecer vazio.
        if (empty($_SESSION['admin_role'])) {
            $admin = $this->admins->find((int) $_SESSION['admin_user_id']);

            if (!$admin || $admin['status'] !== 'active') {
                unset($_SESSION['admin_user_id'], $_SESSION['admin_user_name'], $_SESSION['admin_role']);

                return $this->redirectToLogin();
            }

            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_user_name'] = $admin['name'];
        }

        return $handler->handle($request);
    }

    private function redirectToLogin(): Response
    {
        return $this->responseFactory->createResponse()
            ->withHeader('Location', base_url('/admin/login'))
            ->withStatus(302);
    }
}
