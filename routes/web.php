<?php

declare(strict_types=1);

use App\Controllers\Site\CartController;
use App\Controllers\Site\CatalogController;
use App\Controllers\Site\CheckoutController;
use App\Controllers\Site\HomeController;
use App\Controllers\Site\OfferController;
use App\Controllers\Site\OrderStatusController;
use App\Controllers\Site\ProductController;
use App\Controllers\Site\SeoController;
use App\Middleware\FeatureGateMiddleware;
use App\Middleware\MaintenanceModeMiddleware;
use Slim\App;

return function (App $app) {
    $app->get('/sitemap.xml', SeoController::class . ':sitemap');
    $app->get('/robots.txt', SeoController::class . ':robots');

    $app->group('', function ($group) {
        $group->get('/', HomeController::class);
        $group->get('/loja', CatalogController::class . ':shop');
        $group->get('/categoria/{slug}', CatalogController::class . ':category');
        $group->get('/ofertas', OfferController::class);
        $group->get('/produto/{slug}', ProductController::class);

        $group->get('/carrinho', CartController::class . ':index');
        $group->post('/carrinho/itens', CartController::class . ':addItem');
        $group->post('/carrinho/itens/{id}/atualizar', CartController::class . ':updateItem');
        $group->post('/carrinho/itens/{id}/remover', CartController::class . ':removeItem');
        $group->post('/carrinho/cupom', CartController::class . ':applyCoupon')
            ->add(new FeatureGateMiddleware('coupon_enabled'));
        $group->post('/carrinho/cupom/remover', CartController::class . ':removeCoupon')
            ->add(new FeatureGateMiddleware('coupon_enabled'));

        $group->get('/finalizar-pedido', CheckoutController::class . ':show');
        $group->post('/finalizar-pedido', CheckoutController::class . ':submit');

        $group->get('/pedido/{numero}', OrderStatusController::class);
    })->add(new MaintenanceModeMiddleware());
};
