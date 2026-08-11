<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Services\Settings\FeatureManager;
use App\Services\Settings\FeatureRegistry;
use App\Services\Settings\SettingsRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class FeatureController
{
    public function __construct(
        private readonly Twig $view,
        private readonly SettingsRepository $settings,
        private readonly FeatureManager $features,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $optional = array_map(function (array $feature) {
            $feature['enabled'] = $this->features->isEnabled($feature['key']);

            return $feature;
        }, FeatureRegistry::optional());

        return $this->view->render($response, 'admin/settings/features.twig', [
            'core' => FeatureRegistry::core(),
            'optional' => $optional,
            'checkoutMode' => $this->features->setting('checkout_mode', 'whatsapp'),
            'flash' => flash_pull(),
        ]);
    }

    public function toggle(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();
        $key = $args['key'];

        $validKeys = array_column(\App\Services\Settings\FeatureRegistry::optional(), 'key');

        if (csrf_verify($data['csrf_token'] ?? null) && in_array($key, $validKeys, true)) {
            $enabled = ($data['enabled'] ?? '0') === '1';
            $this->features->setEnabled($key, $enabled);
            flash_set('success', 'Funcionalidade atualizada.');
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/funcionalidades'))->withStatus(302);
    }

    public function updateCheckoutMode(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (csrf_verify($data['csrf_token'] ?? null)) {
            $mode = $data['checkout_mode'] ?? 'whatsapp';
            if (in_array($mode, ['whatsapp', 'whatsapp_payment', 'online'], true)) {
                $this->settings->set('checkout_mode', $mode, 'string');
                flash_set('success', 'Modo de finalização atualizado.');
            }
        }

        return $response->withHeader('Location', base_url('/admin/configuracoes/funcionalidades'))->withStatus(302);
    }
}
