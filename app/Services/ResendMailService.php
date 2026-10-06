<?php

namespace App\Services;

use App\Services\SettingService;
use Resend\Laravel\Facades\Resend;
use RuntimeException;

class ResendMailService
{
    /**
     * Send an email using the Resend configuration
     * stored in the database.
     */
    public static function send(
        string|array $to,
        string $subject,
        string $html
    ): array {
        $config = SettingService::getResendConfig();

        if (!$config) {
            throw new RuntimeException(
                'Resend email service is not configured.'
            );
        }

        if (empty($config['api_key'])) {
            throw new RuntimeException(
                'Resend API key is missing.'
            );
        }

        if (!($config['is_active'] ?? false)) {
            throw new RuntimeException(
                'Resend email service is disabled.'
            );
        }

        $fromAddress = $config['from_address'] ?? null;
        $fromName = $config['from_name'] ?? null;

        if (!$fromAddress) {
            throw new RuntimeException(
                'Resend sender email address is missing.'
            );
        }

        $from = $fromName
            ? "{$fromName} <{$fromAddress}>"
            : $fromAddress;

        /*
         * The Resend Laravel facade normally reads its API key
         * from configuration. Because our API key is stored in
         * the database, set it dynamically before sending.
         */
        config([
            'services.resend.key' => $config['api_key'],
        ]);

        $result = Resend::emails()->send([
            'from' => $from,
            'to' => is_array($to) ? $to : [$to],
            'subject' => $subject,
            'html' => $html,
        ]);

        return $result->toArray();
    }
}