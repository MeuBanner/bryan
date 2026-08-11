<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminUserRepository;
use App\Support\Roles;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class AdminUserController
{
    public function __construct(
        private readonly Twig $view,
        private readonly AdminUserRepository $admins,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/users/index.twig', [
            'users' => $this->admins->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/users/form.twig', [
            'user' => null,
            'roles' => Roles::all(),
            'flash' => flash_pull(),
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $user = $this->admins->find((int) $args['id']);

        if (!$user) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/users/form.twig', [
            'user' => $user,
            'roles' => Roles::all(),
            'flash' => flash_pull(),
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role = in_array($data['role'] ?? '', Roles::all(), true) ? $data['role'] : 'admin';

        if ($name === '' || $email === '' || strlen($password) < 6) {
            flash_set('error', 'Preencha nome, e-mail e uma senha com pelo menos 6 caracteres.');

            return $response->withHeader('Location', base_url('/admin/usuarios/novo'))->withStatus(302);
        }

        if ($this->admins->emailExists($email)) {
            flash_set('error', 'Já existe um usuário com este e-mail.');

            return $response->withHeader('Location', base_url('/admin/usuarios/novo'))->withStatus(302);
        }

        $this->admins->create($name, $email, $password, $role);
        flash_set('success', 'Usuário criado.');

        return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = (array) $request->getParsedBody();

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $role = in_array($data['role'] ?? '', Roles::all(), true) ? $data['role'] : 'admin';
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $password = trim((string) ($data['password'] ?? ''));

        $user = $this->admins->find($id);
        if ($user && $user['role'] === 'super_admin' && ($role !== 'super_admin' || $status !== 'active') && $this->admins->countSuperAdmins() <= 1) {
            flash_set('error', 'Não é possível remover o último super administrador ativo.');

            return $response->withHeader('Location', base_url("/admin/usuarios/$id/editar"))->withStatus(302);
        }

        if ($this->admins->emailExists($email, $id)) {
            flash_set('error', 'Já existe um usuário com este e-mail.');

            return $response->withHeader('Location', base_url("/admin/usuarios/$id/editar"))->withStatus(302);
        }

        $this->admins->update($id, $name, $email, $role, $status, $password !== '' ? $password : null);
        flash_set('success', 'Usuário atualizado.');

        return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $user = $this->admins->find($id);
            if ($user && $user['role'] === 'super_admin' && $this->admins->countSuperAdmins() <= 1) {
                flash_set('error', 'Não é possível excluir o último super administrador.');

                return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
            }

            $this->admins->delete($id);
            flash_set('success', 'Usuário removido.');
        }

        return $response->withHeader('Location', base_url('/admin/usuarios'))->withStatus(302);
    }
}
