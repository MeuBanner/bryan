<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CategoryRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class CategoryController
{
    use AjaxRespondTrait;

    public function __construct(
        private readonly Twig $view,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/categories/index.twig', [
            'categories' => $this->categories->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/categories/form.twig', [
            'category' => null,
            'flash' => flash_pull(),
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $category = $this->categories->find((int) $args['id']);

        if (!$category) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/categories/form.twig', [
            'category' => $category,
            'flash' => flash_pull(),
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        return $this->save($request, $response, null);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        return $this->save($request, $response, (int) $args['id']);
    }

    private function save(Request $request, Response $response, ?int $id): Response
    {
        $data = (array) $request->getParsedBody();
        $formRedirect = $id ? "/admin/categorias/$id/editar" : '/admin/categorias/nova';

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/categorias');
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            return $this->respondSaved($request, $response, false, 'Informe o nome da categoria.', $formRedirect);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify($name);
        $slug = $this->uniqueSlug($slug, $id);

        $payload = [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status' => ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if ($id) {
            $this->categories->update($id, $payload);

            return $this->respondSaved($request, $response, true, 'Categoria atualizada.', '/admin/categorias');
        }

        $newId = $this->categories->create($payload);

        return $this->respondSaved($request, $response, true, 'Categoria criada.', '/admin/categorias', "/admin/categorias/$newId/editar");
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->categories->delete((int) $args['id']);
            flash_set('success', 'Categoria removida.');
        }

        return $response->withHeader('Location', base_url('/admin/categorias'))->withStatus(302);
    }

    private function uniqueSlug(string $slug, ?int $excludeId): string
    {
        $base = $slug;
        $i = 1;
        while ($this->categories->slugExists($slug, $excludeId)) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}
