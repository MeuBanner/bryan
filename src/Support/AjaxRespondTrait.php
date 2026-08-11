<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Resposta unica para os formularios do admin: quando o submit vem via fetch (JS),
 * devolve JSON e a pagina nao recarrega (so mostra um toast); quando vem de um
 * submit classico (JS desabilitado), cai no fluxo antigo de flash + redirect.
 */
trait AjaxRespondTrait
{
    private function wantsJson(Request $request): bool
    {
        return $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest'
            || str_contains($request->getHeaderLine('Accept'), 'application/json');
    }

    private function respondSaved(
        Request $request,
        Response $response,
        bool $ok,
        string $message,
        string $classicRedirect,
        ?string $ajaxRedirect = null
    ): Response {
        if ($this->wantsJson($request)) {
            $payload = ['ok' => $ok, 'message' => $message];
            if ($ok && $ajaxRedirect) {
                $payload['redirect'] = base_url($ajaxRedirect);
            }
            $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));

            return $response->withHeader('Content-Type', 'application/json')->withStatus($ok ? 200 : 422);
        }

        flash_set($ok ? 'success' : 'error', $message);

        return $response->withHeader('Location', base_url($classicRedirect))->withStatus(302);
    }
}
