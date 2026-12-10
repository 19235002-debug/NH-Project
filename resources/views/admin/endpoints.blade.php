@extends('layouts.admin')

@section('title', 'Pengaturan Server & Hosting - GM Panel')

@section('content')
@php
    $isLocalMode = ($config['mode'] ?? 'local') === 'local';
    $currentDomain = $config['domain'] ?? $detectedLanIp;
    $savedHostingDomain = (!$isLocalMode && !filter_var($currentDomain, FILTER_VALIDATE_IP) && $currentDomain !== 'localhost')
        ? $currentDomain
        : '';
    $isCpanelType = !empty($config['use_ws_proxy']) || ((int) ($config['ws_port'] ?? 8080) === 80);
@endphp

<div class="max-w-5xl mx-auto space-y-6 animate-fade-in">

    <!-- Ringkasan Status Server Aktif (1 Baris Ringkas) -->
    <div class="glass-panel p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border {{ $isLocalMode ? 'border-cyan-500/30' : 'border-amber-500/30' }}">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl shrink-0 {{ $isLocalMode ? 'bg-cyan-500/15 text-cyan-300 border border-cyan-500/30' : 'bg-amber-500/15 text-amber-300 border border-amber-500/30' }}">
                <i class="fa-solid {{ $isLocalMode ? 'fa-house-laptop' : 'fa-cloud' }}"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Server Aktif:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isLocalMode ? 'bg-cyan-500/20 text-cyan-300' : 'bg-amber-500/20 text-amber-300' }}">
                        {{ $isLocalMode ? 'Mode Local Offline (PC)' : 'Mode Hosting Online' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $wsDaemonAlive ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $wsDaemonAlive ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                        Game Server: {{ $wsDaemonAlive ? 'ONLINE' : 'OFFLINE' }}
                    </span>
                </div>
                <div class="text-base sm:text-lg font-mono font-bold text-white mt-1 break-all">
                    {{ $config['http_url'] ?? ('http://' . $detectedLanIp) }}
                </div>
                <div class="text-xs text-slate-400 mt-0.5">
                    APK Terpasang: <span class="text-slate-200 font-semibold">{{ $apkInfo['exists'] ? $apkInfo['size_mb'] . ' MB' : 'Belum ada' }}</span>
                    @if(!empty($config['apk_built_for']))
                        · Target APK: <span class="font-mono text-cyan-300">{{ $config['apk_built_for'] }}</span>
                    @endif
                    · OTA <span class="font-mono text-slate-300">v{{ $config['ota_version'] ?? 1006 }}</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if(!$wsDaemonAlive)
                <form action="{{ route('admin.game-server.control') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="start">
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm transition-all inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-play"></i> Nyalakan Server Game
                    </button>
                </form>
            @else
                <form action="{{ route('admin.game-server.control') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="restart">
                    <button type="submit" class="btn-ninja-secondary text-xs py-2.5 px-3.5">
                        <i class="fa-solid fa-rotate text-cyan-300"></i> Restart Server
                    </button>
                </form>
            @endif
            <a href="{{ route('public.download') }}" class="btn-ninja-gold text-xs sm:text-sm py-2.5 px-4">
                <i class="fa-solid fa-download"></i> Download APK
            </a>
        </div>
    </div>

    <!-- Pilihan Utama: 2 Kartu Simpel (Local Offline vs Domain Hosting Baru) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- KARTU 1: MODE LOCAL OFFLINE (1 KLIK) -->
        <div class="glass-panel p-6 flex flex-col justify-between space-y-5 relative overflow-hidden {{ $isLocalMode ? 'ring-2 ring-cyan-400/60' : '' }}">
            @if($isLocalMode)
                <span class="absolute top-4 right-4 px-2.5 py-1 rounded-full bg-cyan-500/20 border border-cyan-400/40 text-[10px] font-bold text-cyan-300">
                    <i class="fa-solid fa-circle-check"></i> SEDANG DIPAKAI
                </span>
            @endif

            <div class="space-y-3">
                <div class="w-11 h-11 rounded-xl bg-cyan-500/15 text-cyan-300 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-wifi"></i>
                </div>
                <div>
                    <h2 class="font-title font-bold text-xl text-white">1. Mode Local Offline</h2>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                        Main langsung lewat PC/Laptop sendiri (LDPlayer, Emulator, atau HP satu Wi-Fi) tanpa sewa hosting.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-950/70 border border-white/10 space-y-1">
                    <div class="text-[11px] text-slate-400">IP Lokal PC Anda (Otomatis):</div>
                    <div class="font-mono font-bold text-base text-cyan-300">{{ $detectedLanIp }}</div>
                    <div class="text-[11px] text-slate-500">Web: port 80 · Game WS: port 8080</div>
                </div>

                <ul class="text-xs text-slate-300 space-y-1.5 pt-1">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400"></i> Nyalakan lewat <code>start_local_offline.bat</code></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400"></i> Instal APK di Emulator / HP &amp; langsung main</li>
                </ul>
            </div>

            <form action="{{ route('admin.endpoints.apply') }}" method="POST" class="space-y-2.5 pt-2 border-t border-white/10">
                @csrf
                <input type="hidden" name="mode" value="local">
                <input type="hidden" name="protocol" value="http">
                <input type="hidden" name="domain" value="{{ $detectedLanIp }}">
                <input type="hidden" name="http_port" value="80">
                <input type="hidden" name="ws_host" value="{{ $detectedLanIp }}">
                <input type="hidden" name="ws_port" value="8080">
                <input type="hidden" name="build_apk" id="localBuildApkFlag" value="0">

                <button type="submit"
                        onclick="document.getElementById('localBuildApkFlag').value='0';"
                        class="w-full py-2.5 px-4 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold text-xs sm:text-sm transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-bolt"></i> Aktifkan Local Offline ({{ $detectedLanIp }})
                </button>

                @if($canBuildApk)
                    <button type="submit"
                            onclick="document.getElementById('localBuildApkFlag').value='1'; this.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i> Membuat APK Lokal (~20 dtk)...';"
                            class="w-full btn-ninja-secondary py-2 text-xs">
                        <i class="fa-brands fa-android text-emerald-400"></i> Buat Ulang APK untuk IP {{ $detectedLanIp }}
                    </button>
                @endif
            </form>
        </div>

        <!-- KARTU 2: PINDAH KE HOSTING / DOMAIN BARU (CUKUP ISI DOMAIN) -->
        <div class="glass-panel p-6 flex flex-col justify-between space-y-5 relative overflow-hidden {{ !$isLocalMode ? 'ring-2 ring-amber-400/60' : '' }}">
            @if(!$isLocalMode)
                <span class="absolute top-4 right-4 px-2.5 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 text-[10px] font-bold text-amber-300">
                    <i class="fa-solid fa-circle-check"></i> SEDANG DIPAKAI
                </span>
            @endif

            <form action="{{ route('admin.endpoints.apply') }}" method="POST" class="flex flex-col justify-between h-full space-y-4" id="simpleHostingForm">
                @csrf
                <input type="hidden" name="mode" value="hosting">
                <input type="hidden" name="protocol" value="https" id="shProtocol">
                <input type="hidden" name="http_port" value="443" id="shHttpPort">
                <input type="hidden" name="ws_port" value="{{ $isCpanelType ? '80' : '8080' }}" id="shWsPort">
                <input type="hidden" name="use_ws_proxy" value="{{ $isCpanelType ? '1' : '0' }}" id="shWsProxy">

                <div class="space-y-4">
                    <div class="w-11 h-11 rounded-xl bg-amber-500/15 text-amber-300 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-globe"></i>
                    </div>
                    <div>
                        <h2 class="font-title font-bold text-xl text-white">2. Pindah ke Hosting Baru</h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Punya domain/hosting baru? Cukup ketik nama domainnya di bawah, semua file game &amp; APK otomatis menyesuaikan.
                        </p>
                    </div>

                    <!-- Satu Input Saja: Nama Domain -->
                    <div>
                        <label class="block text-xs font-bold text-slate-200 mb-1.5">Nama Domain Hosting Baru</label>
                        <input type="text"
                               name="domain"
                               id="shDomain"
                               value="{{ $savedHostingDomain }}"
                               placeholder="contoh: nh.domainbaru.my.id"
                               required
                               class="input-ninja font-mono text-sm">
                    </div>

                    <!-- Pilihan Tipe Hosting Simpel -->
                    <div>
                        <label class="block text-xs font-bold text-slate-200 mb-1.5">Jenis Hosting yang Dipakai</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="hosting_kind" value="cpanel" class="peer sr-only" {{ $isCpanelType ? 'checked' : '' }}>
                                <div class="p-2.5 rounded-xl border border-white/10 bg-slate-950/60 peer-checked:border-amber-400 peer-checked:bg-amber-500/15 transition-all">
                                    <div class="text-xs font-bold text-white">cPanel / Shared</div>
                                    <div class="text-[10px] text-slate-400">HTTPS standar (umum)</div>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="hosting_kind" value="vps" class="peer sr-only" {{ !$isCpanelType ? 'checked' : '' }}>
                                <div class="p-2.5 rounded-xl border border-white/10 bg-slate-950/60 peer-checked:border-amber-400 peer-checked:bg-amber-500/15 transition-all">
                                    <div class="text-xs font-bold text-white">VPS / Cloud</div>
                                    <div class="text-[10px] text-slate-400">Port langsung (:8080)</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    @if($canBuildApk)
                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-500/10 border border-amber-500/25 cursor-pointer">
                            <input type="checkbox" name="build_apk" value="1" checked id="shBuildApk">
                            <span class="text-xs text-slate-200">
                                <strong>Sekalian buatkan APK baru</strong> untuk domain ini
                            </span>
                        </label>
                    @endif
                </div>

                <div class="pt-2 border-t border-white/10">
                    <button type="submit"
                            id="shSubmitBtn"
                            class="w-full btn-ninja-gold py-2.5 text-xs sm:text-sm">
                        <i class="fa-solid fa-paper-plane"></i> Terapkan Domain Hosting Baru
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Pengaturan Port Manual (Disembunyikan agar tidak membingungkan, hanya dibuka jika perlu) -->
    <details class="glass-panel group">
        <summary class="p-4 sm:px-6 cursor-pointer list-none flex items-center justify-between text-xs font-bold text-slate-400 hover:text-white transition-colors">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-sliders text-slate-500"></i> Pengaturan Port Manual / Custom (Opsional — Buka jika butuh atur port sendiri)
            </span>
            <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="px-6 pb-6 pt-2 border-t border-white/10">
            <form action="{{ route('admin.endpoints.apply') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 mb-1">Mode</label>
                        <select name="mode" class="input-ninja text-xs">
                            <option value="local" {{ $isLocalMode ? 'selected' : '' }}>Local Offline</option>
                            <option value="hosting" {{ !$isLocalMode ? 'selected' : '' }}>Cloud Hosting</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 mb-1">Protokol</label>
                        <select name="protocol" class="input-ninja text-xs">
                            <option value="http" {{ ($config['protocol'] ?? 'http') === 'http' ? 'selected' : '' }}>HTTP</option>
                            <option value="https" {{ ($config['protocol'] ?? '') === 'https' ? 'selected' : '' }}>HTTPS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 mb-1">Domain / IP</label>
                        <input type="text" name="domain" value="{{ $config['domain'] ?? $detectedLanIp }}" required class="input-ninja font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 mb-1">Port Web / Port WS</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="http_port" value="{{ $config['http_port'] ?? 80 }}" required class="input-ninja font-mono text-xs" title="Port HTTP/HTTPS">
                            <input type="number" name="ws_port" value="{{ $config['ws_port'] ?? 8080 }}" required class="input-ninja font-mono text-xs" title="Port WebSocket">
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-300">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="use_ws_proxy" value="1" {{ !empty($config['use_ws_proxy']) ? 'checked' : '' }}>
                            <span>Reverse Proxy <code>/nadsocket</code> (:80)</span>
                        </label>
                        @if($canBuildApk)
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="build_apk" value="1">
                                <span>Sekalian Build Ulang APK</span>
                            </label>
                        @endif
                    </div>

                    <button type="submit" class="btn-ninja-secondary text-xs py-2 px-4">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Konfigurasi Manual
                    </button>
                </div>
            </form>
        </div>
    </details>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('input[name="hosting_kind"]');
    const wsPortEl = document.getElementById('shWsPort');
    const wsProxyEl = document.getElementById('shWsProxy');
    const form = document.getElementById('simpleHostingForm');
    const btn = document.getElementById('shSubmitBtn');
    const buildChk = document.getElementById('shBuildApk');

    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            if (this.value === 'cpanel') {
                wsPortEl.value = '80';
                wsProxyEl.value = '1';
            } else {
                wsPortEl.value = '8080';
                wsProxyEl.value = '0';
            }
        });
    });

    form?.addEventListener('submit', function () {
        if (btn) {
            btn.innerHTML = (buildChk && buildChk.checked)
                ? '<i class="fa-solid fa-spinner fa-spin"></i> Memindahkan Domain & Membuat APK (~20 dtk)...'
                : '<i class="fa-solid fa-spinner fa-spin"></i> Memindahkan Domain...';
        }
    });
});
</script>
@endpush
@endsection
