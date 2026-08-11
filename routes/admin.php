<?php

declare(strict_types=1);

use App\Controllers\Admin\AbandonedCartController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FeatureController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Site\MercadoPagoWebhookController;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\FeatureGateMiddleware;
use Slim\App;

return function (App $app) {
    $app->get('/admin/login', AuthController::class . ':showLogin');
    $app->post('/admin/login', AuthController::class . ':login');
    $app->post('/admin/logout', AuthController::class . ':logout');

    $app->group('', function ($group) {
        $group->get('/admin', DashboardController::class);

        $group->get('/admin/categorias', CategoryController::class . ':index');
        $group->get('/admin/categorias/nova', CategoryController::class . ':create');
        $group->post('/admin/categorias', CategoryController::class . ':store');
        $group->get('/admin/categorias/{id}/editar', CategoryController::class . ':edit');
        $group->post('/admin/categorias/{id}', CategoryController::class . ':update');
        $group->post('/admin/categorias/{id}/excluir', CategoryController::class . ':destroy');

        $group->get('/admin/produtos', ProductController::class . ':index');
        $group->get('/admin/produtos/novo', ProductController::class . ':create');
        $group->post('/admin/produtos', ProductController::class . ':store');
        $group->get('/admin/produtos/{id}/editar', ProductController::class . ':edit');
        $group->post('/admin/produtos/{id}', ProductController::class . ':update');
        $group->post('/admin/produtos/{id}/excluir', ProductController::class . ':destroy');
        $group->post('/admin/produtos/{id}/imagens/{imageId}/excluir', ProductController::class . ':destroyImage');

        $group->get('/admin/pedidos', OrderController::class . ':index');
        $group->get('/admin/pedidos/{id}', OrderController::class . ':show');
        $group->post('/admin/pedidos/{id}/status', OrderController::class . ':updateStatus');

        $group->get('/admin/cupons', CouponController::class . ':index');
        $group->get('/admin/cupons/novo', CouponController::class . ':create');
        $group->post('/admin/cupons', CouponController::class . ':store');
        $group->get('/admin/cupons/{id}/editar', CouponController::class . ':edit');
        $group->post('/admin/cupons/{id}', CouponController::class . ':update');
        $group->post('/admin/cupons/{id}/excluir', CouponController::class . ':destroy');

        $group->get('/admin/carrinhos-abandonados', AbandonedCartController::class . ':index');

        $group->get('/admin/configuracoes/funcionalidades', FeatureController::class . ':index');
        $group->post('/admin/configuracoes/funcionalidades/{key}/toggle', FeatureController::class . ':toggle');
        $group->post('/admin/configuracoes/checkout', FeatureController::class . ':updateCheckoutMode');

        $group->get('/admin/configuracoes/loja', SettingsController::class . ':store');
        $group->post('/admin/configuracoes/loja', SettingsController::class . ':saveStore');

        $group->get('/admin/configuracoes/cliente', SettingsController::class . ':customer');
        $group->post('/admin/configuracoes/cliente', SettingsController::class . ':saveCustomer');

        $group->get('/admin/configuracoes/frete', SettingsController::class . ':shipping');
        $group->post('/admin/configuracoes/frete', SettingsController::class . ':saveShipping');

        $group->get('/admin/configuracoes/pix', SettingsController::class . ':pix');

        $group->get('/admin/configuracoes/mercadopago', SettingsController::class . ':mercadopago');
        $group->post('/admin/configuracoes/mercadopago', SettingsController::class . ':saveMercadopago');

        $group->get('/admin/configuracoes/email', SettingsController::class . ':email');
        $group->post('/admin/configuracoes/email', SettingsController::class . ':saveEmail');

        $group->get('/admin/configuracoes/carrinho-abandonado', SettingsController::class . ':abandonedCart');
        $group->post('/admin/configuracoes/carrinho-abandonado', SettingsController::class . ':saveAbandonedCart');
    })->add(new AdminAuthMiddleware($app->getResponseFactory()));

    // Webhook do Mercado Pago fica fora da autenticação admin (chamado pelo gateway).
    $app->post('/webhooks/mercadopago', MercadoPagoWebhookController::class)
        ->add(new FeatureGateMiddleware('mercadopago_enabled'));
};
