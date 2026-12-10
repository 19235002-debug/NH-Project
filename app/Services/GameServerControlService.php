<?php

namespace App\Services;

class GameServerControlService
{
    public static function getWsPort(): int
    {
        $portFile = base_path('.game_port');
        if (is_file($portFile)) {
            $p = (int) trim((string) @file_get_contents($portFile));
            if ($p > 0 && $p <= 65535) {
                return $p;
            }
        }
        return (int) env('GAME_WS_PORT', 8080);
    }

    public static function isRunning(?int $port = null): bool
    {
        $p = $port ?: self::getWsPort();
        $fp = @fsockopen('127.0.0.1', $p, $errno, $errstr, 0.35);
        if (is_resource($fp)) {
            fclose($fp);
            return true;
        }
        return false;
    }

    public static function stop(): bool
    {
        if (!function_exists('shell_exec')) {
            return false;
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            // Windows: terminate python/pythonw processes executing game_server.py
            $ps = 'powershell -NoProfile -Command "Get-CimInstance Win32_Process | Where-Object { $_.CommandLine -like \'*game_server.py*\' -and ($_.Name -like \'python*\') } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }"';
            @shell_exec($ps . ' 2>&1');
        } else {
            @shell_exec('pkill -f "game_server.py" 2>&1');
        }

        // Wait up to 1.5s for socket to close
        $port = self::getWsPort();
        for ($i = 0; $i < 6; $i++) {
            if (!self::isRunning($port)) {
                return true;
            }
            usleep(250000);
        }
        return !self::isRunning($port);
    }

    public static function start(): array
    {
        $port = (int) env('GAME_WS_PORT', 8080);
        if (self::isRunning($port)) {
            return ['ok' => true, 'message' => "Server Game sudah berjalan di port {$port}."];
        }

        if (!function_exists('shell_exec') && !function_exists('pclose')) {
            return ['ok' => false, 'message' => 'Fungsi eksekusi proses dinonaktifkan oleh hosting ini.'];
        }

        $base = base_path();
        $script = base_path('game_server.py');
        $log = base_path('game_server.log');

        if (!is_file($script)) {
            return ['ok' => false, 'message' => 'File game_server.py tidak ditemukan.'];
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            $pyBin = 'python';
            if (is_file('C:\\laragon\\bin\\python\\python-3.10\\python.exe')) {
                $pyBin = 'C:\\laragon\\bin\\python\\python-3.10\\python.exe';
            }
            $psCmd = sprintf(
                'powershell -NoProfile -Command "Start-Process -FilePath \'%s\' -ArgumentList \'game_server.py\' -WorkingDirectory \'%s\' -WindowStyle Hidden -RedirectStandardOutput \'%s\' -RedirectStandardError \'%s\'"',
                str_replace("'", "''", $pyBin),
                str_replace("'", "''", $base),
                str_replace("'", "''", $log),
                str_replace("'", "''", $base . '\\game_server_err.log')
            );
            @shell_exec($psCmd . ' 2>&1');
        } else {
            $cmd = sprintf(
                'cd %s && nohup python3 game_server.py >> %s 2>&1 &',
                escapeshellarg($base),
                escapeshellarg($log)
            );
            @shell_exec($cmd);
        }

        // Wait up to 3 seconds for port to listen
        for ($i = 0; $i < 12; $i++) {
            usleep(250000);
            $activePort = self::getWsPort();
            if (self::isRunning($activePort) || self::isRunning($port)) {
                $finalPort = self::isRunning($activePort) ? $activePort : $port;
                return ['ok' => true, 'message' => "Server Game berhasil dinyalakan (ws://0.0.0.0:{$finalPort}/nadsocket)!"];
            }
        }

        return ['ok' => false, 'message' => 'Proses dijalankan, namun port WebSocket belum merespons. Cek Log Teknis Server.'];
    }

    public static function restart(): array
    {
        self::stop();
        usleep(300000);
        return self::start();
    }
}

