@extends('layouts.public')
@section('title', 'Status Server - Ninja Heroes')
@section('content')
<div class="space-y-5">
    <h1 class="font-title font-bold text-2xl text-white flex items-center gap-2"><i class="fa-solid fa-signal text-ninja-cyan"></i> Status Server</h1>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="glass-panel p-4">
            <div class="text-[11px] uppercase text-slate-400 font-bold">Total Akun</div>
            <div class="text-2xl font-bold text-white mt-1">{{ number_format($totalPlayers) }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-[11px] uppercase text-slate-400 font-bold">Versi OTA</div>
            <div class="text-2xl font-bold text-white mt-1">{{ $otaVersion ?? '-' }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-[11px] uppercase text-slate-400 font-bold">Jumlah Server</div>
            <div class="text-2xl font-bold text-white mt-1">{{ $servers->count() }}</div>
        </div>
    </div>

    <div class="glass-panel p-5 space-y-3">
        <h2 class="font-title font-bold text-base text-white">Daftar Server</h2>
        @forelse($servers as $s)
            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-white/[0.04] border border-white/10">
                <div>
                    <div class="text-sm font-bold text-white">{{ $s->name }}
                        @if($s->is_new) <span class="text-[10px] text-cyan-300">NEW</span> @endif
                        @if($s->is_recommend) <span class="text-[10px] text-amber-300">REKOMENDASI</span> @endif
                    </div>
                    <div class="text-[11px] text-slate-400">Kondisi: {{ $s->state_tag }}</div>
                </div>
                @if($s->status)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[11px] font-bold text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Online
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-500/15 border border-rose-500/30 text-[11px] font-bold text-rose-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span> Maintenance
                    </span>
                @endif
            </div>
        @empty
            <div class="text-sm text-slate-400">Belum ada server terdaftar.</div>
        @endforelse
    </div>

    @if($latestNotice)
        <div class="glass-panel p-5">
            <div class="text-[11px] uppercase text-slate-400 font-bold mb-1">Pengumuman Terbaru</div>
            <div class="font-bold text-white">{{ $latestNotice->title }}</div>
            <div class="text-sm text-slate-300 mt-1 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($latestNotice->content, 280) }}</div>
            <a href="{{ route('info.news') }}" class="text-xs font-bold text-ninja-cyan mt-2 inline-block">Baca semua berita →</a>
        </div>
    @endif
</div>
@endsection

