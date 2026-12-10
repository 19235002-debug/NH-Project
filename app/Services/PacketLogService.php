<?php

namespace App\Services;

use App\Models\ApkIncomingLog;

class PacketLogService
{
    public const DEFAULT_DAYS = 7;

    private static function configPath(): string
    {
        return storage_path('app/log_retention.json');
    }

    public static function getRetentionDays(): int
    {
        $path = self::configPath();
        if (is_file($path)) {
            $data = json_decode((string) @file_get_contents($path), true);
            if (is_array($data) && isset($data['days'])) {
                return max(0, min(90, (int) $data['days']));
            }
        }
        return self::DEFAULT_DAYS;
    }

    public static function setRetentionDays(int $days): int
    {
        $clean = max(0, min(90, $days));
        @mkdir(storage_path('app'), 0775, true);
        file_put_contents(self::configPath(), json_encode([
            'days' => $clean,
            'updated_at' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ], JSON_PRETTY_PRINT));
        return $clean;
    }

    public static function pruneOldLogs(?int $daysOverride = null): int
    {
        $days = $daysOverride ?? self::getRetentionDays();
        if ($days <= 0) {
            return 0;
        }
        try {
            return (int) ApkIncomingLog::where('created_at', '<', now()->subDays($days))->delete();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

