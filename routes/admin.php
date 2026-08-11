<?php

declare(strict_types=1);

use App\Controllers\Admin\AbandonedCartController;
use App\Controllers\Admin\AdminUserController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BannerController;
use App\Controllers\Admin\CashTransactionController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FeatureController;
use App\Controllers\Admin\OfferController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PopupController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\StockController;
use App\Controllers\Site\MercadoPagoWebhookController;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\FeatureGateMiddleware;
use App\Middleware\RoleGateMiddleware;
use Slim\App;

return function (App $app) {
    $app->get('/admin/login', AuthController::class . ':showLogin');
    $app->post('/admin/login', AuthController::class . ':login');
    $app->post('/admin/logout', AuthController::class . ':logout');

    $app->group('', function ($group) {
        $group->get('/admin', DashboardController::class);

        // Catalogo
        $group->group('', function ($g) {
            $g->get('/admin/categorias', CategoryController::class . ':index');
            $g->get('/admin/categorias/nova', CategoryController::class . ':create');
            $g->post('/admin/categorias', CategoryController::class . ':store');
            $g->get('/admin/categorias/{id}/editar', CategoryController::class . ':edit');
            $g->post('/admin/categorias/{id}', CategoryController::class . ':update');
            $g->post('/admin/categorias/{id}/excluir', CategoryController::class . ':destroy');

            $g->get('/admin/produtos', ProductController::class . ':index');
            $g->get('/admin/produtos/novo', ProductController::class . ':create');
            $g->post('/admin/produtos', ProductController::class . ':store');
            $g->get('/admin/produtos/{id}/editar', ProductController::class . ':edit');
            $g->post('/admin/produtos/{id}', ProductController::class . ':update');
            $g->post('/admin/produtos/{id}/excluir', ProductController::class . ':destroy');
            $g->post('/admin/produtos/{id}/imagens/{imageId}/excluir', ProductController::class . ':destroyImage');
            $g->post('/admin/produtos/{id}/imagens/{imageId}/principal', ProductController::class . ':setPrimaryImage');
            $g->post('/admin/produtos/{id}/imagens/reordenar', ProductController::class . ':reorderImages');
        })->add(new RoleGateMiddleware('products'));

        // Estoque
        $group->group('', function ($g) {
            $g->get('/admin/estoque', StockController::class . ':index');
            $g->post('/admin/estoque/ajustar', StockController::class . ':adjust');
        })->add(new RoleGateMiddleware('stock'));

        // Pedidos
        $group->group('', function ($g) {
            $g->get('/admin/pedidos', OrderController::class . ':index');
            $g->get('/admin/pedidos/{id}', OrderController::class . ':show');
            $g->post('/admin/pedidos/{id}/status', OrderController::class . ':updateStatus');
        })->add(new RoleGateMiddleware('orders'));

        // Cupons
        $group->group('', function ($g) {
            $g->get('/admin/cupons', CouponController::class . ':index');
            $g->get('/admin/cupons/novo', CouponController::class . ':create');
            $g->post('/admin/cupons', CouponController::class . ':store');
            $g->get('/admin/cupons/{id}/editar', CouponController::class . ':edit');
            $g->post('/admin/cupons/{id}', CouponController::class . ':update');
            $g->post('/admin/cupons/{id}/excluir', CouponController::class . ':destroy');
        })->add(new RoleGateMiddleware('coupons'));

        // Ofertas
        $group->group('', function ($g) {
            $g->get('/admin/ofertas', OfferController::class . ':index');
            $g->post('/admin/ofertas/{id}', OfferController::class . ':update');
        })->add(new RoleGateMiddleware('offers'));

        // Banners
        $group->group('', function ($g) {
            $g->get('/admin/banners', BannerController::class . ':index');
            $g->get('/admin/banners/novo', BannerController::class . ':create');
            $g->post('/admin/banners', BannerController::class . ':store');
            $g->get('/admin/banners/{id}/editar', BannerController::class . ':edit');
            $g->post('/admin/banners/{id}', BannerController::class . ':update');
            $g->post('/admin/banners/{id}/excluir', BannerController::class . ':destroy');
        })->add(new RoleGateMiddleware('banners'));

        // Popups
        $group->group('', function ($g) {
            $g->get('/admin/popups', PopupController::class . ':index');
            $g->get('/admin/popups/novo', PopupController::class . ':create');
            $g->post('/admin/popups', PopupController::class . ':store');
            $g->get('/admin/popups/{id}/editar', PopupController::class . ':edit');
            $g->post('/admin/popups/{id}', PopupController::class . ':update');
            $g->post('/admin/popups/{id}/excluir', PopupController::class . ':destroy');
        })->add(new RoleGateMiddleware('popups'));

        // Carrinhos abandonados
        $group->group('', function ($g) {
            $g->get('/admin/carrinhos-abandonados', AbandonedCartController::class . ':index');
        })->add(new RoleGateMiddleware('abandoned_carts'));

        // Financeiro
        $group->group('', function ($g) {
            $g->get('/admin/financeiro', CashTransactionController::class . ':index');
            $g->get('/admin/financeiro/novo', CashTransactionController::class . ':create');
            $g->post('/admin/financeiro', CashTransactionController::class . ':store');
            $g->get('/admin/financeiro/{id}/editar', CashTransactionController::class . ':edit');
            $g->post('/admin/financeiro/{id}', CashTransactionController::class . ':update');
            $g->post('/admin/financeiro/{id}/excluir', CashTransactionController::class . ':destroy');
        })->add(new RoleGateMiddleware('cash_flow'));

        // Relatorios
        $group->group('', function ($g) {
            $g->get('/admin/relatorios', ReportController::class . ':index');
            $g->get('/admin/relatorios/exportar', ReportController::class . ':exportCsv');
        })->add(new RoleGateMiddleware('reports'));

        // Usuarios administrativos - apenas super_admin
        $group->group('', function ($g) {
            $g->get('/admin/usuarios', AdminUserController::class . ':index');
            $g->get('/admin/usuarios/novo', AdminUserController::class . ':create');
            $g->post('/admin/usuarios', AdminUserController::class . ':store');
            $g->get('/admin/usuarios/{id}/editar', AdminUserController::class . ':edit');
            $g->post('/admin/usuarios/{id}', AdminUserController::class . ':update');
            $g->post('/admin/usuarios/{id}/excluir', AdminUserController::class . ':destroy');
        })->add(new RoleGateMiddleware('users'));

        // Configuracoes
        $group->group('', function ($g) {
            $g->get('/admin/configuracoes/funcionalidades', FeatureController::class . ':index');
            $g->post('/admin/configuracoes/funcionalidades/{key}/toggle', FeatureController::class . ':toggle');
            $g->post('/admin/configuracoes/checkout', FeatureController::class . ':updateCheckoutMode');

            $g->get('/admin/configuracoes/loja', SettingsController::class . ':store');
            $g->post('/admin/configuracoes/loja', SettingsController::class . ':saveStore');

            $g->get('/admin/configuracoes/aparencia', SettingsController::class . ':appearance');
            $g->post('/admin/configuracoes/aparencia', SettingsController::class . ':saveAppearance');

            $g->get('/admin/configuracoes/seo', SettingsController::class . ':seo');
            $g->post('/admin/configuracoes/seo', SettingsController::class . ':saveSeo');

            $g->get('/admin/configuracoes/funcionamento', SettingsController::class . ':operation');
            $g->post('/admin/configuracoes/funcionamento', SettingsController::class . ':saveOperation');

            $g->get('/admin/configuracoes/cliente', SettingsController::class . ':customer');
            $g->post('/admin/configuracoes/cliente', SettingsController::class . ':saveCustomer');

            $g->get('/admin/configuracoes/frete', SettingsController::class . ':shipping');
            $g->post('/admin/configuracoes/frete', SettingsController::class . ':saveShipping');

            $g->get('/admin/configuracoes/pix', SettingsController::class . ':pix');

            $g->get('/admin/configuracoes/mercadopago', SettingsController::class . ':mercadopago');
            $g->post('/admin/configuracoes/mercadopago', SettingsController::class . ':saveMercadopago');

            $g->get('/admin/configuracoes/email', SettingsController::class . ':email');
            $g->post('/admin/configuracoes/email', SettingsController::class . ':saveEmail');

            $g->get('/admin/configuracoes/carrinho-abandonado', SettingsController::class . ':abandonedCart');
            $g->post('/admin/configuracoes/carrinho-abandonado', SettingsController::class . ':saveAbandonedCart');
        })->add(new RoleGateMiddleware('settings'));
    })->add(new AdminAuthMiddleware($app->getResponseFactory(), $app->getContainer()->get(\App\Repositories\AdminUserRepository::class)));

    // Webhook do Mercado Pago fica fora da autenticação admin (chamado pelo gateway).
    $app->post('/webhooks/mercadopago', MercadoPagoWebhookController::class)
        ->add(new FeatureGateMiddleware('mercadopago_enabled'));
};
