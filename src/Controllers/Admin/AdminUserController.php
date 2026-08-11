<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminUserRepository;
use App\Support\AjaxRespondTrait;
use App\Support\Roles;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class AdminUserController
{
    use AjaxRespondTrait;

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
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/usuarios');
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role = in_array($data['role'] ?? '', Roles::all(), true) ? $data['role'] : 'admin';

        if ($name === '' || $email === '' || strlen($password) < 6) {
            return $this->respondSaved($request, $response, false, 'Preencha nome, e-mail e uma senha com pelo menos 6 caracteres.', '/admin/usuarios/novo');
        }

        if ($this->admins->emailExists($email)) {
            return $this->respondSaved($request, $response, false, 'Já existe um usuário com este e-mail.', '/admin/usuarios/novo');
        }

        $newId = $this->admins->create($name, $email, $password, $role);

        return $this->respondSaved($request, $response, true, 'Usuário criado.', '/admin/usuarios', "/admin/usuarios/$newId/editar");
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = (array) $request->getParsedBody();
        $formRedirect = "/admin/usuarios/$id/editar";

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/usuarios');
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $role = in_array($data['role'] ?? '', Roles::all(), true) ? $data['role'] : 'admin';
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $password = trim((string) ($data['password'] ?? ''));

        $user = $this->admins->find($id);
        if ($user && $user['role'] === 'super_admin' && ($role !== 'super_admin' || $status !== 'active') && $this->admins->countSuperAdmins() <= 1) {
            return $this->respondSaved($request, $response, false, 'Não é possível remover o último super administrador ativo.', $formRedirect);
        }

        if ($this->admins->emailExists($email, $id)) {
            return $this->respondSaved($request, $response, false, 'Já existe um usuário com este e-mail.', $formRedirect);
        }

        $this->admins->update($id, $name, $email, $role, $status, $password !== '' ? $password : null);

        return $this->respondSaved($request, $response, true, 'Usuário atualizado.', '/admin/usuarios');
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
