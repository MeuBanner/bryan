<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminUserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class AuthController
{
    public function __construct(
        private readonly Twig $view,
        private readonly AdminUserRepository $admins,
    ) {
    }

    public function showLogin(Request $request, Response $response): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (!empty($_SESSION['admin_user_id'])) {
            return $response->withHeader('Location', base_url('/admin'))->withStatus(302);
        }

        return $this->view->render($response, 'admin/login.twig', ['flash' => flash_pull()]);
    }

    public function login(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/login'))->withStatus(302);
        }

        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $admin = $this->admins->findByEmail($email);

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            flash_set('error', 'E-mail ou senha inválidos.');

            return $response->withHeader('Location', base_url('/admin/login'))->withStatus(302);
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = (int) $admin['id'];
        $_SESSION['admin_user_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];

        return $response->withHeader('Location', base_url('/admin'))->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['admin_user_id'], $_SESSION['admin_user_name'], $_SESSION['admin_role']);

        return $response->withHeader('Location', base_url('/admin/login'))->withStatus(302);
    }
}
