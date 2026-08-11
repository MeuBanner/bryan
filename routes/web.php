<?php

declare(strict_types=1);

use App\Controllers\Site\CartController;
use App\Controllers\Site\CatalogController;
use App\Controllers\Site\CheckoutController;
use App\Controllers\Site\HomeController;
use App\Controllers\Site\OrderStatusController;
use App\Controllers\Site\ProductController;
use App\Middleware\FeatureGateMiddleware;
use Slim\App;

return function (App $app) {
    $app->get('/', HomeController::class);
    $app->get('/loja', CatalogController::class . ':shop');
    $app->get('/categoria/{slug}', CatalogController::class . ':category');
    $app->get('/produto/{slug}', ProductController::class);

    $app->get('/carrinho', CartController::class . ':index');
    $app->post('/carrinho/itens', CartController::class . ':addItem');
    $app->post('/carrinho/itens/{id}/atualizar', CartController::class . ':updateItem');
    $app->post('/carrinho/itens/{id}/remover', CartController::class . ':removeItem');
    $app->post('/carrinho/cupom', CartController::class . ':applyCoupon')
        ->add(new FeatureGateMiddleware('coupon_enabled'));
    $app->post('/carrinho/cupom/remover', CartController::class . ':removeCoupon')
        ->add(new FeatureGateMiddleware('coupon_enabled'));

    $app->get('/finalizar-pedido', CheckoutController::class . ':show');
    $app->post('/finalizar-pedido', CheckoutController::class . ':submit');

    $app->get('/pedido/{numero}', OrderStatusController::class);
};
