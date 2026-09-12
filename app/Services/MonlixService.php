<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

class MonlixService
{
    /**
     * Get Monlix configuration from database.
     */
    public function getConfig(): array
    {
        $config = SettingService::getOfferwallNetwork('monlix');

        if (!$config) {
            throw new RuntimeException('Monlix configuration not found.');
        }

        if (empty($config['is_active'])) {
            throw new RuntimeException('Monlix offerwall is not active.');
        }

        if (empty($config['app_id'])) {
            throw new RuntimeException('Monlix App ID is not configured.');
        }

        if (empty($config['secret'])) {
            throw new RuntimeException('Monlix Secret Key is not configured.');
        }

        return $config;
    }

    /**
     * Build the Monlix offerwall URL for a user.
     */
    public function buildOfferwallUrl(
        User $user,
        string $trackingId
    ): string {
        $config = $this->getConfig();

        return 'https://offers.monlix.com/?' . http_build_query([
            'appid' => $config['app_id'],
            'userid' => $user->id,
            'subid' => $trackingId,
        ]);
    }
}