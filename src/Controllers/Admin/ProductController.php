<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Views\Twig;

final class ProductController
{
    private const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $page = max(1, (int) ($request->getQueryParams()['page'] ?? 1));
        $search = trim((string) ($request->getQueryParams()['q'] ?? ''));

        return $this->view->render($response, 'admin/products/index.twig', [
            'result' => $this->products->paginateForAdmin($page, 20, $search ?: null),
            'search' => $search,
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/products/form.twig', [
            'product' => null,
            'images' => [],
            'categories' => $this->categories->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $product = $this->products->find((int) $args['id']);

        if (!$product) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/products/form.twig', [
            'product' => $product,
            'images' => $this->products->images((int) $product['id']),
            'categories' => $this->categories->all(),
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

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            flash_set('error', 'Sessão expirada, tente novamente.');

            return $response->withHeader('Location', base_url('/admin/produtos'))->withStatus(302);
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            flash_set('error', 'Informe o nome do produto.');
            $redirect = $id ? "/admin/produtos/$id/editar" : '/admin/produtos/novo';

            return $response->withHeader('Location', base_url($redirect))->withStatus(302);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify($name);
        $slug = $this->uniqueSlug($slug, $id);

        $payload = array_merge($data, ['name' => $name, 'slug' => $slug]);

        if ($id) {
            $this->products->update($id, $payload);
            $productId = $id;
            flash_set('success', 'Produto atualizado.');
        } else {
            $productId = $this->products->create($payload);
            flash_set('success', 'Produto criado.');
        }

        $this->handleImageUpload($request, $productId);

        return $response->withHeader('Location', base_url('/admin/produtos'))->withStatus(302);
    }

    private function handleImageUpload(Request $request, int $productId): void
    {
        $files = $request->getUploadedFiles();
        /** @var UploadedFileInterface[] $uploaded */
        $uploaded = $files['images'] ?? [];

        foreach ($uploaded as $file) {
            if (!$file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
                continue;
            }

            $mime = $file->getClientMediaType();
            if (!isset(self::ALLOWED_MIME[$mime]) || $file->getSize() > 5 * 1024 * 1024) {
                continue;
            }

            $filename = 'produto-' . $productId . '-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED_MIME[$mime];
            $file->moveTo(uploads_dir() . '/' . $filename);

            $this->products->addImage($productId, 'uploads/products/' . $filename);
        }
    }

    public function setPrimaryImage(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->products->setPrimaryImage((int) $args['id'], (int) $args['imageId']);
            flash_set('success', 'Imagem principal atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/produtos/' . $args['id'] . '/editar'))->withStatus(302);
    }

    public function reorderImages(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->products->reorderImages((int) $args['id'], (array) ($data['image_ids'] ?? []));
        }

        return $response->withHeader('Location', base_url('/admin/produtos/' . $args['id'] . '/editar'))->withStatus(302);
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->products->delete((int) $args['id']);
            flash_set('success', 'Produto removido.');
        }

        return $response->withHeader('Location', base_url('/admin/produtos'))->withStatus(302);
    }

    public function destroyImage(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->products->deleteImage((int) $args['imageId']);
            flash_set('success', 'Imagem removida.');
        }

        return $response->withHeader('Location', base_url('/admin/produtos/' . $args['id'] . '/editar'))->withStatus(302);
    }

    private function uniqueSlug(string $slug, ?int $excludeId): string
    {
        $base = $slug;
        $i = 1;
        while ($this->products->slugExists($slug, $excludeId)) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}
