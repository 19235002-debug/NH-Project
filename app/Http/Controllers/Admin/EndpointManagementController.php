<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EndpointManagementController extends Controller
{
    private function detectLanIp(): string
    {
        try {
            $script = base_path('endpoint_manager.py');
            if (is_file($script) && function_exists('shell_exec')) {
                $out = trim((string) @shell_exec('python ' . escapeshellarg($script) . ' --detect-ip 2>&1'));
                if (filter_var($out, FILTER_VALIDATE_IP) && !str_starts_with($out, '127.')) {
                    return $out;
                }
            }
        } catch (\Throwable $e) {
        }

        if (function_exists('getHostByName') && function_exists('getHostName')) {
            $ip = @getHostByName((string) @getHostName());
            if ($ip && filter_var($ip, FILTER_VALIDATE_IP) && !str_starts_with($ip, '127.')) {
                return $ip;
            }
        }

        $serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
        if ($serverAddr && filter_var($serverAddr, FILTER_VALIDATE_IP) && !str_starts_with($serverAddr, '127.')) {
            return $serverAddr;
        }

        return '127.0.0.1';
    }

    private function getConfig(): array
    {
        $path = storage_path('app/endpoint_config.json');
        $lanIp = $this->detectLanIp();
        $defaults = [
            'mode' => 'local',
            'protocol' => 'http',
            'domain' => $lanIp,
            'http_port' => 80,
            'http_url' => 'http://' . $lanIp,
            'ws_host' => $lanIp,
            'ws_port' => (int) env('GAME_WS_PORT', 8080),
            'use_ws_proxy' => false,
            'ota_version' => $this->readCurrentOtaVersion(),
            'apk_built_for' => null,
            'updated_at' => null,
        ];

        if (is_file($path)) {
            $decoded = json_decode((string) @file_get_contents($path), true);
            if (is_array($decoded)) {
                return array_merge($defaults, $decoded);
            }
        }

        $appUrl = (string) env('APP_URL', 'http://' . $lanIp);
        $parsed = parse_url($appUrl) ?: [];
        $proto = ($parsed['scheme'] ?? 'http') === 'https' ? 'https' : 'http';
        $dom = $parsed['host'] ?? env('GAME_HOST', $lanIp);
        $hPort = (int) ($parsed['port'] ?? ($proto === 'https' ? 443 : 80));
        $isLocal = filter_var($dom, FILTER_VALIDATE_IP) || in_array($dom, ['localhost', '127.0.0.1']);

        $defaults['mode'] = $isLocal ? 'local' : 'hosting';
        $defaults['protocol'] = $proto;
        $defaults['domain'] = $dom;
        $defaults['http_port'] = $hPort;
        $defaults['http_url'] = $this->buildHttpUrl($proto, $dom, $hPort);
        $defaults['ws_host'] = (string) env('GAME_HOST', $dom);
        $defaults['ws_port'] = $isLocal ? (int) env('GAME_WS_PORT', 8080) : (int) env('GAME_PUBLIC_WS_PORT', 80);
        $defaults['use_ws_proxy'] = !$isLocal && $defaults['ws_port'] === 80;

        return $defaults;
    }

    private function readCurrentOtaVersion(): int
    {
        $mf = public_path('gamedata/manifest.json');
        if (is_file($mf)) {
            $j = json_decode((string) @file_get_contents($mf), true);
            if (isset($j['version'])) {
                return (int) $j['version'];
            }
        }
        return 1005;
    }

    private function buildHttpUrl(string $protocol, string $domain, int $httpPort): string
    {
        $proto = strtolower($protocol) === 'https' ? 'https' : 'http';
        $dom = preg_replace('#^https?://#i', '', trim($domain));
        $dom = explode('/', (string) $dom)[0];
        $dom = explode(':', $dom)[0];
        if (($proto === 'http' && $httpPort === 80) || ($proto === 'https' && $httpPort === 443)) {
            return "{$proto}://{$dom}";
        }
        return "{$proto}://{$dom}:{$httpPort}";
    }

    private function checkTcpPort(string $host, int $port, float $timeout = 0.45): bool
    {
        $target = in_array($host, ['0.0.0.0', '']) ? '127.0.0.1' : $host;
        $fp = @fsockopen($target, $port, $errno, $errstr, $timeout);
        if ($fp) {
            fclose($fp);
            return true;
        }
        return false;
    }

    private function canBuildApkLocally(): bool
    {
        return is_file(base_path('HERO LEGEND ORI.apk'))
            && is_file(base_path('endpoint_manager.py'))
            && is_file(base_path('tools/baksmali.jar'))
            && is_file(base_path('tools/smali.jar'));
    }

    public function index()
    {
        $config = $this->getConfig();
        $detectedLanIp = $this->detectLanIp();
        $canBuildApk = $this->canBuildApkLocally();

        $localWsPort = \App\Services\GameServerControlService::getWsPort();
        $wsDaemonAlive = \App\Services\GameServerControlService::isRunning($localWsPort);

        $apkPath = public_path('download/OkkaNHNE-Private.apk');
        if (!is_file($apkPath)) {
            $apkPath = base_path('OkkaNHNE-Private.apk');
        }
        $apkInfo = [
            'exists' => is_file($apkPath),
            'size_mb' => is_file($apkPath) ? round(filesize($apkPath) / 1048576, 2) : 0,
            'modified' => is_file($apkPath) ? date('Y-m-d H:i:s', filemtime($apkPath)) : '-',
        ];

        return view('admin.endpoints', compact(
            'config',
            'detectedLanIp',
            'canBuildApk',
            'wsDaemonAlive',
            'localWsPort',
            'apkInfo'
        ));
    }

    public function apply(Request $request)
    {
        @set_time_limit(300);

        $validated = $request->validate([
            'mode' => 'required|in:local,hosting',
            'protocol' => 'required|in:http,https',
            'domain' => 'required|string|max:120',
            'http_port' => 'required|integer|min:1|max:65535',
            'ws_host' => 'nullable|string|max:120',
            'ws_port' => 'required|integer|min:1|max:65535',
            'use_ws_proxy' => 'nullable|boolean',
            'build_apk' => 'nullable|boolean',
        ]);

        $mode = $validated['mode'];
        $protocol = $validated['protocol'];
        $domain = preg_replace('#^https?://#i', '', trim($validated['domain']));
        $domain = explode('/', (string) $domain)[0];
        $domain = explode(':', $domain)[0];
        if ($mode === 'local' && ($domain === '' || $domain === 'auto')) {
            $domain = $this->detectLanIp();
        }

        $httpPort = (int) $validated['http_port'];
        $wsHost = trim((string) ($validated['ws_host'] ?? ''));
        $wsHost = $wsHost !== '' ? explode(':', explode('/', preg_replace('#^wss?://#i', '', $wsHost))[0])[0] : $domain;
        $wsPort = (int) $validated['ws_port'];
        $useWsProxy = $request->boolean('use_ws_proxy', false);
        $wantBuildApk = $request->boolean('build_apk', false);

        // If running on local Windows/PC with Python + endpoint_manager.py available, delegate when building APK or directly
        $pyScript = base_path('endpoint_manager.py');
        if ($wantBuildApk && !$this->canBuildApkLocally()) {
            return back()->with('error', 'Build ulang file APK hanya tersedia di mesin yang memiliki HERO LEGEND ORI.apk & Android SDK (PC Lokal). Untuk cPanel/Hosting, gunakan tombol Simpan & Update Endpoint + OTA.');
        }

        if (is_file($pyScript) && function_exists('proc_open') && ($wantBuildApk || DIRECTORY_SEPARATOR === '\\')) {
            $cmd = sprintf(
                'python %s --mode %s --protocol %s --domain %s --http-port %d --ws-host %s --ws-port %d%s%s',
                escapeshellarg($pyScript),
                escapeshellarg($mode),
                escapeshellarg($protocol),
                escapeshellarg($domain),
                $httpPort,
                escapeshellarg($wsHost),
                $wsPort,
                $useWsProxy ? ' --ws-proxy' : '',
                $wantBuildApk ? ' --build-apk' : ''
            );

            $descriptors = [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = @proc_open($cmd, $descriptors, $pipes, base_path());
            if (is_resource($proc)) {
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exitCode = proc_close($proc);
                if ($exitCode === 0) {
                    $httpUrl = $this->buildHttpUrl($protocol, $domain, $httpPort);
                    $msg = $wantBuildApk
                        ? "Endpoint {$httpUrl} (WS {$wsHost}:{$wsPort}), OTA Manifest, dan File APK berhasil diperbarui & ditandatangani!"
                        : "Endpoint {$httpUrl} (WS {$wsHost}:{$wsPort}) & OTA Manifest berhasil diterapkan!";
                    return back()->with('success', $msg);
                }
                return back()->with('error', 'Gagal menjalankan builder endpoint: ' . trim($stderr ?: $stdout));
            }
        }

        // Pure PHP fallback (works on any cPanel / Linux shared hosting even without Python/exec!)
        try {
            $httpUrl = $this->buildHttpUrl($protocol, $domain, $httpPort);
            $nextVer = $this->readCurrentOtaVersion() + 1;
            $prevCfg = $this->getConfig();

            $newCfg = [
                'mode' => $mode,
                'protocol' => $protocol,
                'domain' => $domain,
                'http_port' => $httpPort,
                'http_url' => $httpUrl,
                'ws_host' => $wsHost,
                'ws_port' => $wsPort,
                'use_ws_proxy' => $useWsProxy,
                'ota_version' => $nextVer,
                'apk_built_for' => $prevCfg['apk_built_for'] ?? null,
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ];

            @mkdir(storage_path('app'), 0775, true);
            file_put_contents(storage_path('app/endpoint_config.json'), json_encode($newCfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            @file_put_contents(base_path('.last_synced_ip'), $wsHost);

            // 1. Update .env
            $envFile = base_path('.env');
            if (is_file($envFile) && is_writable($envFile)) {
                $envTxt = (string) file_get_contents($envFile);
                $pairs = [
                    'APP_URL' => $httpUrl,
                    'GAME_HOST' => $wsHost,
                    'GAME_WS_PORT' => (string) ($useWsProxy ? 8080 : $wsPort),
                    'GAME_PUBLIC_WS_PORT' => (string) $wsPort,
                ];
                foreach ($pairs as $k => $v) {
                    if (preg_match("/^{$k}=.*/m", $envTxt)) {
                        $envTxt = (string) preg_replace("/^{$k}=.*/m", "{$k}={$v}", $envTxt);
                    } else {
                        $envTxt = rtrim($envTxt, "\r\n") . "\n{$k}={$v}\n";
                    }
                }
                file_put_contents($envFile, $envTxt);
            }

            // 2. Update game_servers in MySQL
            if (Schema::hasTable('game_servers')) {
                if (DB::table('game_servers')->count() === 0) {
                    DB::table('game_servers')->insert([
                        'name' => 'S1 - Konoha Village',
                        'host' => $wsHost,
                        'port' => $wsPort,
                        'status' => 1,
                        'is_new' => 1,
                        'is_recommend' => 1,
                        'state_tag' => 'smooth',
                    ]);
                } else {
                    DB::table('game_servers')->update([
                        'host' => $wsHost,
                        'port' => $wsPort,
                    ]);
                }
            }

            // 3. Patch OTA UI/backend-adapter.js & manifest.json
            $otaBaPath = public_path('gamedata_emu/nh-ota/releases/1.0.0/UI/backend-adapter.js');
            if (is_file($otaBaPath)) {
                $js = (string) file_get_contents($otaBaPath);
                $cfgJson = json_encode([
                    'http' => $httpUrl,
                    'gameHost' => $wsHost,
                    'wsPort' => $wsPort,
                    'version' => '1.1.3',
                ], JSON_UNESCAPED_SLASHES);

                $js = (string) preg_replace('/var\s+__NH_BACKEND_CONFIG\s*=\s*\{[^;\n]+\};/', "var __NH_BACKEND_CONFIG={$cfgJson};", $js);
                $js = (string) preg_replace("/REGISTER_URL\s*=\s*'[^']*'/", "REGISTER_URL = '{$httpUrl}/register'", $js);
                $js = (string) preg_replace("/FORGOT_URL\s*=\s*'[^']*'/", "FORGOT_URL = '{$httpUrl}/login'", $js);
                $js = (string) preg_replace("/DISCORD_URL\s*=\s*'[^']*'/", "DISCORD_URL = '{$httpUrl}/'", $js);
                $js = (string) preg_replace('/(ninjafighter\\\\\.com\)\(\\\\\/\[\^\\\\s\]\*\)\?\/gi,")[^"]+(")/', '${1}' . $httpUrl . '${2}', $js);

                file_put_contents($otaBaPath, $js);
                $altBa = base_path('gamedata/files/UI/backend-adapter.js');
                if (is_dir(dirname($altBa))) {
                    @file_put_contents($altBa, $js);
                }

                $baSize = strlen($js);
                $baSha = hash('sha256', $js);

                foreach ([
                    public_path('gamedata/manifest.json'),
                    public_path('ninja/gamedata/manifest.json'),
                    public_path('gamedata_emu/nh-ota/installed.json'),
                    base_path('gamedata/manifest.json'),
                ] as $mfFile) {
                    if (is_file($mfFile)) {
                        $mf = json_decode((string) file_get_contents($mfFile), true);
                        if (is_array($mf)) {
                            $mf['version'] = $nextVer;
                            $mf['name'] = "nh-{$nextVer}";
                            $mf['base'] = "{$httpUrl}/gamedata_emu/nh-ota/releases/1.0.0/";
                            if (isset($mf['files']) && is_array($mf['files'])) {
                                foreach ($mf['files'] as &$fObj) {
                                    if (($fObj['p'] ?? '') === 'UI/backend-adapter.js') {
                                        $fObj['s'] = $baSize;
                                        $fObj['h'] = $baSha;
                                        break;
                                    }
                                }
                            }
                            file_put_contents($mfFile, json_encode($mf, JSON_UNESCAPED_SLASHES));
                        }
                    }
                }
            }

            return back()->with('success', "Endpoint {$httpUrl} (WS {$wsHost}:{$wsPort}) & OTA v{$nextVer} berhasil disimpan!");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan endpoint: ' . $e->getMessage());
        }
    }
}

