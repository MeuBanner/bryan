<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Services\Settings\FeatureManager;

/**
 * Reservado para recuperação de carrinho e notificações por e-mail via SMTP.
 * As configurações (smtp_host, smtp_port, smtp_user, smtp_pass, remetente) já ficam
 * salvas em `settings` - o envio real não é implementado nesta versão.
 */
final class MailerService
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function isConfigured(): bool
    {
        return (string) $this->features->setting('smtp_host', '') !== '';
    }

    public function send(string $to, string $subject, string $body): bool
    {
        if (!$this->features->isEnabled('email_recovery_enabled') || !$this->isConfigured()) {
            return false;
        }

        // Reservado: enviar via PHPMailer/SMTP usando as configurações salvas em settings.
        return false;
    }
}
