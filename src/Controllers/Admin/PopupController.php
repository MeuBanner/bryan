<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\PopupRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Views\Twig;

final class PopupController
{
    use AjaxRespondTrait;

    private const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly Twig $view,
        private readonly PopupRepository $popups,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/popups/index.twig', [
            'popups' => $this->popups->all(),
            'flash' => flash_pull(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/popups/form.twig', ['popup' => null, 'flash' => flash_pull()]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $popup = $this->popups->find((int) $args['id']);

        if (!$popup) {
            return $response->withStatus(404);
        }

        return $this->view->render($response, 'admin/popups/form.twig', ['popup' => $popup, 'flash' => flash_pull()]);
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
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/popups');
        }

        $existing = $id ? $this->popups->find($id) : null;
        $imagePath = $existing['image'] ?? null;

        $files = $request->getUploadedFiles();
        /** @var UploadedFileInterface|null $file */
        $file = $files['image'] ?? null;
        if ($file && $file->getError() === UPLOAD_ERR_OK) {
            $mime = $file->getClientMediaType();
            if (isset(self::ALLOWED_MIME[$mime]) && $file->getSize() <= 5 * 1024 * 1024) {
                $filename = 'popup-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED_MIME[$mime];
                $file->moveTo(uploads_dir('popups') . '/' . $filename);
                $imagePath = 'uploads/popups/' . $filename;
            }
        }

        $payload = array_merge($data, ['image' => $imagePath]);

        if ($id) {
            $this->popups->update($id, $payload);

            return $this->respondSaved($request, $response, true, 'Popup atualizado.', '/admin/popups');
        }

        $newId = $this->popups->create($payload);

        return $this->respondSaved($request, $response, true, 'Popup criado.', '/admin/popups', "/admin/popups/$newId/editar");
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->popups->delete((int) $args['id']);
            flash_set('success', 'Popup removido.');
        }

        return $response->withHeader('Location', base_url('/admin/popups'))->withStatus(302);
    }
}
