<?php

namespace App\Services;

class MaintenanceService
{
    public const DEFAULT_MESSAGE = 'Server sedang dalam pemeliharaan (Maintenance) untuk pembaruan. Silakan coba beberapa saat lagi.';

    private static function configPath(): string
    {
        return storage_path('app/maintenance.json');
    }

    public static function getState(): array
    {
        $path = self::configPath();
        $defaults = [
            'enabled' => false,
            'message' => self::DEFAULT_MESSAGE,
            'updated_at' => null,
            'updated_by' => null,
        ];

        if (is_file($path)) {
            $data = json_decode((string) @file_get_contents($path), true);
            if (is_array($data)) {
                return array_merge($defaults, $data);
            }
        }

        return $defaults;
    }

    public static function isEnabled(): bool
    {
        return !empty(self::getState()['enabled']);
    }

    public static function getMessage(): string
    {
        $msg = trim((string) (self::getState()['message'] ?? ''));
        return $msg !== '' ? $msg : self::DEFAULT_MESSAGE;
    }

    public static function setState(bool $enabled, ?string $message = null, ?string $updatedBy = null): array
    {
        @mkdir(storage_path('app'), 0775, true);
        $current = self::getState();
        $cleanMsg = trim((string) ($message ?? $current['message'] ?? self::DEFAULT_MESSAGE));
        if ($cleanMsg === '') {
            $cleanMsg = self::DEFAULT_MESSAGE;
        }

        $next = [
            'enabled' => $enabled,
            'message' => $cleanMsg,
            'updated_at' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
            'updated_by' => $updatedBy,
        ];

        file_put_contents(self::configPath(), json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $next;
    }
}

