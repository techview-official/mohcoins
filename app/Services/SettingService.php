<?php

namespace App\Services;

use App\Models\Setting;

class SettingService
{
    /**
     * دریافت تنظیمات یک شبکه آفروال
     */
    public static function getOfferwallNetwork(string $code): ?array
    {
        $value = Setting::get("offerwall_{$code}");

        if ($value === null || $value === '') {
            return null;
        }

        $config = json_decode($value, true);

        return is_array($config) ? $config : null;
    }

    /**
     * ذخیره یا به‌روزرسانی تنظیمات یک شبکه آفروال
     */
    public static function saveOfferwallNetwork(
        string $code,
        array $config
    ): void {
        Setting::set(
            "offerwall_{$code}",
            json_encode($config, JSON_THROW_ON_ERROR),
            'offerwall'
        );
    }

    /**
     * حذف یک شبکه آفروال
     */
    public static function deleteOfferwallNetwork(string $code): void
    {
        Setting::where('key', "offerwall_{$code}")
            ->where('type', 'offerwall')
            ->delete();
    }

    /**
     * دریافت تمام شبکه‌های آفروال
     */
    public static function getAllOfferwallNetworks(): array
    {
        return Setting::where('type', 'offerwall')
            ->get()
            ->map(function (Setting $setting): array {
                $config = json_decode($setting->value, true);

                return [
                    'code' => str_replace(
                        'offerwall_',
                        '',
                        $setting->key
                    ),
                    'config' => is_array($config) ? $config : [],
                ];
            })
            ->values()
            ->toArray();
    }

    /*
    |--------------------------------------------------------------------------
    | NOWPayments
    |--------------------------------------------------------------------------
    */

    /**
     * Endpoint ثابت NOWPayments
     */
    private const NOWPAYMENTS_ENDPOINT =
        'https://api.nowpayments.io/v1/payout';

    /**
     * دریافت تنظیمات NOWPayments
     *
     * Endpoint از دیتابیس خوانده نمی‌شود.
     */
    public static function getPayoutGateway(string $code): ?array
    {
        if ($code !== 'nowpayments') {
            return null;
        }

        $value = Setting::get('payout_nowpayments');

        if ($value === null || $value === '') {
            return null;
        }

        $config = json_decode($value, true);

        if (!is_array($config)) {
            return null;
        }

        $config['api_endpoint'] = self::NOWPAYMENTS_ENDPOINT;

        return $config;
    }

    /**
     * ذخیره تنظیمات NOWPayments
     *
     * api_endpoint عمداً از ورودی حذف می‌شود.
     */
    public static function savePayoutGateway(
        string $code,
        array $config
    ): void {
        if ($code !== 'nowpayments') {
            throw new \InvalidArgumentException(
                'Only NOWPayments is supported as payout gateway.'
            );
        }

        unset($config['api_endpoint']);

        Setting::set(
            'payout_nowpayments',
            json_encode($config, JSON_THROW_ON_ERROR),
            'payout'
        );
    }

    /**
     * حذف تنظیمات NOWPayments
     */
    public static function deletePayoutGateway(string $code): void
    {
        if ($code !== 'nowpayments') {
            return;
        }

        Setting::where('key', 'payout_nowpayments')
            ->where('type', 'payout')
            ->delete();
    }

    /**
     * دریافت تمام درگاه‌های پرداخت
     *
     * فعلاً فقط NOWPayments.
     */
    public static function getAllPayoutGateways(): array
    {
        $gateway = self::getPayoutGateway('nowpayments');

        if ($gateway === null) {
            return [];
        }

        return [
            [
                'code' => 'nowpayments',
                'config' => $gateway,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Telegram
    |--------------------------------------------------------------------------
    */

    public static function getTelegramConfig(): ?array
    {
        $value = Setting::get('telegram_bot');

        return $value
            ? json_decode($value, true)
            : null;
    }

    public static function saveTelegramConfig(array $config): void
    {
        Setting::set(
            'telegram_bot',
            json_encode($config, JSON_THROW_ON_ERROR),
            'telegram'
        );
    }

    public static function deleteTelegramConfig(): void
    {
        Setting::where('key', 'telegram_bot')->delete();

        Setting::where('key', 'telegram_webhook_status')->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Resend
    |--------------------------------------------------------------------------
    */

    /**
     * دریافت تنظیمات Resend
     */
    public static function getResendConfig(): ?array
    {
        $value = Setting::get('resend');

        if ($value === null || $value === '') {
            return null;
        }

        $config = json_decode($value, true);

        return is_array($config) ? $config : null;
    }

    /**
     * ذخیره تنظیمات Resend
     */
    public static function saveResendConfig(array $config): void
    {
        Setting::set(
            'resend',
            json_encode($config, JSON_THROW_ON_ERROR),
            'mail'
        );
    }

    /**
     * حذف تنظیمات Resend
     */
    public static function deleteResendConfig(): void
    {
        Setting::where('key', 'resend')
            ->where('type', 'mail')
            ->delete();
    }
}