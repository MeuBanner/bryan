<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\PaymentGatewaySettingsRepository;
use App\Services\Settings\FeatureManager;
use App\Services\Settings\SettingsRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Views\Twig;

final class SettingsController
{
    public function __construct(
        private readonly Twig $view,
        private readonly SettingsRepository $settings,
        private readonly FeatureManager $features,
        private readonly PaymentGatewaySettingsRepository $gateways,
    ) {
    }

    public function customer(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/customer.twig', [
            'requiredFields' => (array) $this->features->setting('customer_data_required_fields', []),
            'flash' => flash_pull(),
        ]);
    }

    public function saveCustomer(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('customer_data_required_fields', [
                'name' => isset($data['field_name']),
                'whatsapp' => isset($data['field_whatsapp']),
                'email' => isset($data['field_email']),
                'note' => isset($data['field_note']),
            ], 'json');
            flash_set('success', 'Configuração de identificação do cliente atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/cliente'))->withStatus(302);
    }

    public function shipping(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/shipping.twig', [
            'provider' => $this->features->setting('shipping_provider', 'none'),
            'flash' => flash_pull(),
        ]);
    }

    public function saveShipping(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $provider = $data['shipping_provider'] ?? 'none';
            if (in_array($provider, ['none', 'correios', 'melhorenvio'], true)) {
                $this->settings->set('shipping_provider', $provider, 'string');
                flash_set('success', 'Configuração de frete atualizada.');
            }
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/frete'))->withStatus(302);
    }

    public function pix(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/pix.twig', ['flash' => flash_pull()]);
    }

    public function mercadopago(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/mercadopago.twig', [
            'config' => $this->gateways->find('mercadopago'),
            'flash' => flash_pull(),
        ]);
    }

    public function saveMercadopago(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->gateways->save(
                'mercadopago',
                ($data['environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox',
                $data['access_token'] !== '' ? $data['access_token'] : null,
                trim((string) ($data['public_key'] ?? '')) ?: null,
                [],
                isset($data['is_active'])
            );
            flash_set('success', 'Credenciais do Mercado Pago salvas.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/mercadopago'))->withStatus(302);
    }

    public function email(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/email.twig', [
            'smtp' => [
                'host' => $this->features->setting('smtp_host', ''),
                'port' => $this->features->setting('smtp_port', 587),
                'user' => $this->features->setting('smtp_user', ''),
                'from_email' => $this->features->setting('smtp_from_email', ''),
                'from_name' => $this->features->setting('smtp_from_name', ''),
            ],
            'flash' => flash_pull(),
        ]);
    }

    public function saveEmail(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('smtp_host', trim((string) ($data['host'] ?? '')), 'string');
            $this->settings->set('smtp_port', (int) ($data['port'] ?? 587), 'integer');
            $this->settings->set('smtp_user', trim((string) ($data['user'] ?? '')), 'string');
            if (!empty($data['pass'])) {
                $this->settings->set('smtp_pass', $data['pass'], 'string');
            }
            $this->settings->set('smtp_from_email', trim((string) ($data['from_email'] ?? '')), 'string');
            $this->settings->set('smtp_from_name', trim((string) ($data['from_name'] ?? '')), 'string');
            flash_set('success', 'Configuração de e-mail atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/email'))->withStatus(302);
    }

    public function abandonedCart(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/abandoned_cart.twig', [
            'thresholdHours' => (int) $this->features->setting('abandoned_cart_threshold_hours', 2),
            'flash' => flash_pull(),
        ]);
    }

    public function saveAbandonedCart(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $raw = $data['threshold_hours'] ?? 2;
            $hours = $raw === 'custom' ? (int) ($data['threshold_hours_custom'] ?? 2) : (int) $raw;
            $this->settings->set('abandoned_cart_threshold_hours', max(1, $hours), 'integer');
            flash_set('success', 'Configuração de carrinho abandonado atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/carrinho-abandonado'))->withStatus(302);
    }

    public function store(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/store.twig', [
            'storeName' => $this->features->setting('store_name', ''),
            'whatsappNumber' => $this->features->setting('whatsapp_number', ''),
            'whatsappDefaultMessage' => $this->features->setting('whatsapp_default_message', ''),
            'storeEmail' => $this->features->setting('store_email', ''),
            'storePhone' => $this->features->setting('store_phone', ''),
            'storeAddress' => $this->features->setting('store_address', ''),
            'storeInstagram' => $this->features->setting('store_instagram', ''),
            'storeFacebook' => $this->features->setting('store_facebook', ''),
            'storeLogo' => $this->features->setting('store_logo', ''),
            'storeFavicon' => $this->features->setting('store_favicon', ''),
            'flash' => flash_pull(),
        ]);
    }

    public function saveStore(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('store_name', trim((string) ($data['store_name'] ?? '')), 'string');
            $this->settings->set('whatsapp_number', preg_replace('/\D+/', '', (string) ($data['whatsapp_number'] ?? '')), 'string');
            $this->settings->set('whatsapp_default_message', trim((string) ($data['whatsapp_default_message'] ?? '')), 'string');
            $this->settings->set('store_email', trim((string) ($data['store_email'] ?? '')), 'string');
            $this->settings->set('store_phone', trim((string) ($data['store_phone'] ?? '')), 'string');
            $this->settings->set('store_address', trim((string) ($data['store_address'] ?? '')), 'string');
            $this->settings->set('store_instagram', trim((string) ($data['store_instagram'] ?? '')), 'string');
            $this->settings->set('store_facebook', trim((string) ($data['store_facebook'] ?? '')), 'string');

            $logo = $this->storeUpload($request, 'logo');
            if ($logo) {
                $this->settings->set('store_logo', $logo, 'string');
            }

            $favicon = $this->storeUpload($request, 'favicon');
            if ($favicon) {
                $this->settings->set('store_favicon', $favicon, 'string');
            }

            flash_set('success', 'Dados da loja atualizados.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/loja'))->withStatus(302);
    }

    public function appearance(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/appearance.twig', [
            'colorPrimary' => $this->features->setting('color_primary', '#a9762c'),
            'colorSecondary' => $this->features->setting('color_secondary', '#24231f'),
            'flash' => flash_pull(),
        ]);
    }

    public function saveAppearance(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('color_primary', $data['color_primary'] ?? '#a9762c', 'string');
            $this->settings->set('color_secondary', $data['color_secondary'] ?? '#24231f', 'string');
            flash_set('success', 'Aparência atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/aparencia'))->withStatus(302);
    }

    public function seo(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/seo.twig', [
            'seoTitle' => $this->features->setting('seo_title', ''),
            'seoDescription' => $this->features->setting('seo_meta_description', ''),
            'googleAnalytics' => $this->features->setting('google_analytics_id', ''),
            'googleSearchConsole' => $this->features->setting('google_search_console', ''),
            'flash' => flash_pull(),
        ]);
    }

    public function saveSeo(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('seo_title', trim((string) ($data['seo_title'] ?? '')), 'string');
            $this->settings->set('seo_meta_description', trim((string) ($data['seo_meta_description'] ?? '')), 'string');
            $this->settings->set('google_analytics_id', trim((string) ($data['google_analytics_id'] ?? '')), 'string');
            $this->settings->set('google_search_console', trim((string) ($data['google_search_console'] ?? '')), 'string');
            flash_set('success', 'Configurações de SEO atualizadas.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/seo'))->withStatus(302);
    }

    public function operation(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings/operation.twig', [
            'storeOpen' => $this->features->setting('store_open', true),
            'maintenanceMessage' => $this->features->setting('maintenance_message', ''),
            'flash' => flash_pull(),
        ]);
    }

    public function saveOperation(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $this->settings->set('store_open', isset($data['store_open']), 'boolean');
            $this->settings->set('maintenance_message', trim((string) ($data['maintenance_message'] ?? '')), 'string');
            flash_set('success', 'Configuração de funcionamento atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/funcionamento'))->withStatus(302);
    }

    private function storeUpload(Request $request, string $field): ?string
    {
        $files = $request->getUploadedFiles();
        /** @var UploadedFileInterface|null $file */
        $file = $files[$field] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return null;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        $mime = $file->getClientMediaType();
        if (!isset($allowed[$mime]) || $file->getSize() > 2 * 1024 * 1024) {
            return null;
        }

        $filename = $field . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        $file->moveTo(uploads_dir('store') . '/' . $filename);

        return 'uploads/store/' . $filename;
    }
}
