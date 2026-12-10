@extends('layouts.public')
@section('title', 'Panduan & FAQ - Ninja Heroes')
@section('content')
@php
    $faqs = [
        ['Cara instal APK', 'Buka halaman Unduh APK, unduh OkkaNHNE-Private.apk, izinkan "Instal dari sumber tidak dikenal", lalu instal. Bisa juga di LDPlayer, MuMu, atau BlueStacks.'],
        ['Cara update game (OTA)', 'Update otomatis. Cukup buka game dengan internet aktif, dan file terbaru diunduh saat layar loading. Jangan tutup game sebelum selesai. Cek versi terbaru di halaman Status Server.'],
        ['Loading macet atau layar hitam', 'Pastikan internet stabil, tutup paksa game lalu buka lagi agar update OTA selesai. Jika masih bermasalah, hapus data aplikasi lalu login ulang. Akun tidak hilang karena tersimpan di server.'],
        ['Lupa password', 'Saat ini reset dilakukan oleh admin. Hubungi admin lewat Discord dengan menyebutkan username akun Anda. Jika sudah login, password bisa diganti di menu Profil.'],
        ['Cara memakai kode redeem', 'Masukkan kode di kartu "Tukar Kode Redeem Hadiah" pada Dashboard web, atau lewat menu kode di dalam game. Satu kode hanya bisa diklaim satu kali per akun.'],
        ['Cara klaim hadiah pengumuman', 'Pengumuman yang berhadiah Gold bisa diklaim satu kali dari Dashboard web.'],
        ['Akun web dan akun game sama?', 'Ya. Satu akun dipakai di web dan APK, dan datanya sinkron.'],
        ['Menemukan bug', 'Catat langkah kejadian dan screenshot, lalu laporkan ke admin lewat Discord.'],
    ];
@endphp
<div class="space-y-5">
    <h1 class="font-title font-bold text-2xl text-white flex items-center gap-2"><i class="fa-solid fa-circle-question text-ninja-cyan"></i> Panduan & FAQ</h1>
    <div class="space-y-2.5">
        @foreach($faqs as [$q, $a])
            <details class="glass-panel p-4 group">
                <summary class="cursor-pointer font-bold text-sm text-white list-none flex items-center justify-between gap-3">
                    {{ $q }} <i class="fa-solid fa-chevron-down text-slate-400 text-xs group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="text-sm text-slate-300 mt-2 leading-relaxed">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</div>
@endsection

