<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\BannerRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Views\Twig;

final class BannerController
{
    private const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly Twig $view,
        private readonly BannerRepository $banners,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/banners/index.twig', [
            'banners' => $this->banners->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/banners/form.twig', ['banner' => null, 'flash' => flash_pull()]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $banner = $this->banners->find((int) $args['id']);

        if (!$banner) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/banners/form.twig', ['banner' => $banner, 'flash' => flash_pull()]);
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

            return $response->withHeader('Location', base_url('/admin/banners'))->withStatus(302);
        }

        $existing = $id ? $this->banners->find($id) : null;

        $desktopPath = $existing['image_desktop'] ?? null;
        $mobilePath = $existing['image_mobile'] ?? null;

        $uploadedDesktop = $this->storeUpload($request, 'image_desktop');
        if ($uploadedDesktop) {
            $desktopPath = $uploadedDesktop;
        }

        $uploadedMobile = $this->storeUpload($request, 'image_mobile');
        if ($uploadedMobile) {
            $mobilePath = $uploadedMobile;
        }

        if (!$desktopPath) {
            flash_set('error', 'Envie a imagem desktop do banner.');
            $redirect = $id ? "/admin/banners/$id/editar" : '/admin/banners/novo';

            return $response->withHeader('Location', base_url($redirect))->withStatus(302);
        }

        $payload = array_merge($data, ['image_desktop' => $desktopPath, 'image_mobile' => $mobilePath]);

        if ($id) {
            $this->banners->update($id, $payload);
            flash_set('success', 'Banner atualizado.');
        } else {
            $this->banners->create($payload);
            flash_set('success', 'Banner criado.');
        }

        return $response->withHeader('Location', base_url('/admin/banners'))->withStatus(302);
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->banners->delete((int) $args['id']);
            flash_set('success', 'Banner removido.');
        }

        return $response->withHeader('Location', base_url('/admin/banners'))->withStatus(302);
    }

    private function storeUpload(Request $request, string $field): ?string
    {
        $files = $request->getUploadedFiles();
        /** @var UploadedFileInterface|null $file */
        $file = $files[$field] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return null;
        }

        $mime = $file->getClientMediaType();
        if (!isset(self::ALLOWED_MIME[$mime]) || $file->getSize() > 5 * 1024 * 1024) {
            return null;
        }

        $filename = 'banner-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED_MIME[$mime];
        $file->moveTo(uploads_dir('banners') . '/' . $filename);

        return 'uploads/banners/' . $filename;
    }
}
