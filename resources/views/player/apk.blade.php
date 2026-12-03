@extends('layouts.player')

@section('title', 'Unduh Game APK - Ninja Heroes')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto animate-fade-in">

    <!-- Header -->
    <div class="text-center max-w-2xl mx-auto">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-ninja-cyan/15 border border-ninja-cyan/30 text-[11px] font-bold text-cyan-300 mb-3">
            <i class="fa-brands fa-android"></i> Android &amp; PC Emulator Ready
        </div>
        <h1 class="font-title font-bold text-3xl sm:text-4xl text-white tracking-tight">
            Unduh Client Game APK
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-2">
            Installer resmi Ninja Heroes Private Server (Dual-Signed v1+v2 &amp; ZipAligned) siap dimainkan di HP Android, LDPlayer, MuMu, atau BlueStacks.
        </p>
    </div>

    <!-- Main Download Hero Card -->
    <div class="glass-panel p-6 sm:p-8 border-cyan-500/35 relative overflow-hidden flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full bg-ninja-cyan/15 blur-3xl pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left relative z-10">
            <div class="w-20 h-20 rounded-3xl bg-gradient-to-br from-cyan-400/20 to-sky-600/20 border border-cyan-400/40 text-cyan-300 flex items-center justify-center text-4xl shadow-glow-cyan flex-shrink-0">
                <i class="fa-solid fa-mobile-screen-button"></i>
            </div>
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-bold mb-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> RILIS STABIL TERBARU
                </div>
                <h2 class="font-title font-bold text-xl sm:text-2xl text-white break-all">{{ $apkFileName }}</h2>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3 text-xs text-slate-400 mt-1.5">
                    <span>Ukuran: <strong class="text-white font-mono">{{ $apkSizeMb }} MB</strong></span>
                    <span>·</span>
                    <span>Android 6.0+ (ARM64)</span>
                    <span>·</span>
                    <span>OTA Auto-Sync</span>
                </div>
            </div>
        </div>

        <div class="flex-shrink-0 w-full md:w-auto relative z-10">
            @if($apkExists)
                <a href="{{ route('player.apk.download') }}" class="btn-ninja-cyan w-full md:w-auto py-3.5 px-7 text-sm font-extrabold">
                    <i class="fa-solid fa-download"></i> Unduh APK Sekarang
                </a>
            @else
                <button disabled class="btn-ninja-secondary opacity-50 cursor-not-allowed w-full md:w-auto">
                    File APK Belum Tersedia
                </button>
            @endif
        </div>
    </div>

    <!-- Installation Guides -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="glass-panel p-6 space-y-3.5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center text-lg">
                    <i class="fa-brands fa-android"></i>
                </div>
                <h3 class="font-title font-bold text-base text-white">Instalasi di HP Android</h3>
            </div>
            <ol class="text-xs text-slate-300 space-y-2.5 list-decimal list-inside leading-relaxed">
                <li>Klik tombol <strong>Unduh APK Sekarang</strong> dan tunggu unduhan selesai.</li>
                <li>Buka file <code class="text-cyan-300 font-mono">{{ $apkFileName }}</code> dari manajer file.</li>
                <li>Izinkan opsi <strong>Instal dari sumber tidak dikenal</strong> bila diminta.</li>
                <li>Buka game dan login memakai akun Portal Web Anda.</li>
            </ol>
        </div>

        <div class="glass-panel p-6 space-y-3.5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-400 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-desktop"></i>
                </div>
                <h3 class="font-title font-bold text-base text-white">Instalasi di Emulator PC</h3>
            </div>
            <ol class="text-xs text-slate-300 space-y-2.5 list-decimal list-inside leading-relaxed">
                <li>Gunakan emulator 64-bit seperti <strong>LDPlayer 9</strong>, MuMu Player, atau BlueStacks.</li>
                <li>Tarik dan lepas (<em>drag &amp; drop</em>) file APK ke jendela emulator.</li>
                <li>Biarkan patcher OTA memuat aset awal hingga 100%.</li>
                <li>Pilih server <strong>S1 - Konoha Village</strong> dan mulai bermain!</li>
            </ol>
        </div>
    </div>

</div>
@endsection
