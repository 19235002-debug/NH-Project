@extends('layouts.player')

@section('title', 'Download Game APK - Ninja Heroes')

@section('content')
<div class="max-w-2xl mx-auto space-y-5 animate-fade-in">

    <div class="glass-panel p-6 sm:p-8 border-cyan-500/35 text-center space-y-4">
        <div class="w-16 h-16 rounded-2xl bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 flex items-center justify-center text-3xl mx-auto">
            <i class="fa-brands fa-android"></i>
        </div>

        <div>
            <h1 class="font-title font-bold text-2xl sm:text-3xl text-white">Download Game APK</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Bisa langsung diinstal di HP Android maupun Emulator PC (LDPlayer, MuMu, BlueStacks).
            </p>
        </div>

        <div class="text-xs text-slate-300 font-mono">
            File: <strong class="text-white">{{ $apkFileName }}</strong> · Ukuran: <strong class="text-cyan-300">{{ $apkSizeMb }} MB</strong>
        </div>

        <div class="pt-1">
            @if($apkExists)
                <a href="{{ route('player.apk.download') }}" class="btn-ninja-cyan py-3.5 px-8 text-sm font-bold">
                    <i class="fa-solid fa-download"></i> Download APK Sekarang
                </a>
            @else
                <button disabled class="btn-ninja-secondary opacity-50 cursor-not-allowed py-3 px-6 text-xs">
                    File APK Belum Tersedia
                </button>
            @endif
        </div>
    </div>

    <!-- Panduan Singkat 3 Langkah -->
    <div class="glass-panel p-5 space-y-2.5">
        <h2 class="font-title font-bold text-sm text-white">Cara Instal &amp; Main (3 Langkah Mudah)</h2>
        <ol class="text-xs text-slate-300 space-y-1.5 list-decimal list-inside leading-relaxed">
            <li>Klik <strong>Download APK Sekarang</strong>, lalu instal file APK di HP atau tarik ke jendela LDPlayer/Emulator.</li>
            <li>Buka aplikasi game dan tunggu loading update otomatis selesai 100%.</li>
            <li>Login memakai <strong>Username &amp; Password</strong> yang sama dengan akun web ini.</li>
        </ol>
    </div>

</div>
@endsection
