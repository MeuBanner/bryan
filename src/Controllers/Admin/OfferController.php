<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ProductRepository;
use App\Support\AjaxRespondTrait;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class OfferController
{
    use AjaxRespondTrait;

    public function __construct(
        private readonly Twig $view,
        private readonly ProductRepository $products,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/offers/index.twig', [
            'result' => $this->products->paginateForAdmin(1, 500),
            'flash' => flash_pull(),
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();
        $id = (int) $args['id'];

        if (!csrf_verify($data['csrf_token'] ?? null)) {
            return $this->respondSaved($request, $response, false, 'Sessão expirada, tente novamente.', '/admin/ofertas');
        }

        $promo = $data['promo_price'] !== '' ? (float) $data['promo_price'] : null;
        $this->products->updateOfferFields(
            $id,
            $promo,
            isset($data['is_offer']),
            $data['offer_starts_at'] ?? null,
            $data['offer_ends_at'] ?? null
        );

        return $this->respondSaved($request, $response, true, 'Oferta atualizada.', '/admin/ofertas');
    }
}
