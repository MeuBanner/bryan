<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Modules\payments\mercadopago\MercadoPagoService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Endpoint preparado para receber notificações de pagamento do Mercado Pago.
 * Responde 200 e delega ao serviço - o processamento real da notificação
 * (atualizar orders.payment_status) fica reservado para quando a integração for ligada.
 */
final class MercadoPagoWebhookController
{
    public function __construct(private readonly MercadoPagoService $mercadoPago)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $payload = (array) $request->getParsedBody();
        $this->mercadoPago->handleWebhook($payload);

        $response->getBody()->write(json_encode(['received' => true]));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
