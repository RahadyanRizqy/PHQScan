<?php

namespace App\Services;

use App\Models\AppSetting;

class ServiceStatusService
{
    public const KEY_SERVICE_ENABLED = 'service_enabled';

    public const OFF_MESSAGE = 'Layanan PHQScan sedang tidak tersedia silahkan tunggu lain waktu';

    public function isEnabled(): bool
    {
        $value = AppSetting::where('key', self::KEY_SERVICE_ENABLED)->value('value');

        if ($value === null) {
            return true;
        }

        return $value === '1';
    }

    public function setEnabled(bool $enabled): void
    {
        AppSetting::updateOrCreate(
            ['key' => self::KEY_SERVICE_ENABLED],
            ['value' => $enabled ? '1' : '0']
        );
    }
}
