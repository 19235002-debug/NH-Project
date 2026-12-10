@extends('layouts.player')

@section('title', 'Beranda - Ninja Heroes')

@section('content')
@php
    /** @var \App\Models\User $user */
    /** @var \App\Models\ServerNotice|null $notice */
    /** @var \App\Models\PlayerNinja|null $highestGradeNinja */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerNinja> $deployedNinjas */
@endphp
<div class="space-y-5 animate-fade-in">

    <!-- Pengumuman & Klaim Bonus Gold -->
    @if($notice && !($notice->reward_gold > 0 && $hasClaimedNotice))
        <div id="playerNoticeBanner" class="glass-panel p-4 border {{ $notice->reward_gold > 0 ? 'border-amber-500/45 bg-amber-500/10' : 'border-l-4 border-l-ninja-orange' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-white">{{ $notice->title }}</span>
                    @if($notice->reward_gold > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-slate-950">+{{ number_format($notice->reward_gold) }} Gold</span>
                    @endif
                </div>
                <p class="text-xs text-slate-300 whitespace-pre-line">{{ $notice->content }}</p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($notice->reward_gold > 0 && !$hasClaimedNotice)
                    <form action="{{ route('player.notice.claim', $notice->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-ninja-gold px-4 py-2 text-xs">
                            <i class="fa-solid fa-gift"></i> Klaim Gold
                        </button>
                    </form>
                @endif
                <button type="button" onclick="document.getElementById('playerNoticeBanner')?.remove()" class="text-slate-400 hover:text-white px-2">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- Kartu Utama Pemain & Formasi Tim -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 glass-panel p-6 flex flex-col justify-between space-y-5">
            <div>
                <div class="flex items-center gap-2 text-xs mb-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/15 text-cyan-300 font-bold">Level {{ $user->level }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-300 font-bold">VIP {{ $user->vip_level }}</span>
                </div>
                <h1 class="font-title font-bold text-2xl sm:text-3xl text-white">
                    Halo, <span class="text-ninja-orange">{{ $user->username }}</span>!
                </h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">
                    Semua ninja, gacha, dan hadiah yang kamu ambil di sini otomatis masuk ke karakter di dalam Game APK.
                </p>
            </div>

            <!-- 4 Tombol Pintasan Utama -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
                <a href="{{ route('player.gacha') }}" class="btn-ninja-primary py-2.5 text-xs justify-center">
                    <i class="fa-solid fa-torii-gate"></i> Gacha
                </a>
                <a href="{{ route('player.team') }}" class="btn-ninja-secondary py-2.5 text-xs justify-center">
                    <i class="fa-solid fa-users text-cyan-300"></i> Atur Tim
                </a>
                <a href="{{ route('player.shop') }}" class="btn-ninja-secondary py-2.5 text-xs justify-center">
                    <i class="fa-solid fa-store text-amber-300"></i> Toko
                </a>
                <a href="{{ route('player.arena') }}" class="btn-ninja-cyan py-2.5 text-xs justify-center">
                    <i class="fa-solid fa-khanda"></i> Menara
                </a>
            </div>
        </div>

        <!-- Ringkasan Tim Tempur Aktif -->
        <div class="lg:col-span-5 glass-panel p-6 flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Tim Tempur Aktif</span>
                <a href="{{ route('player.team') }}" class="text-xs font-bold text-cyan-300 hover:underline">Ubah Tim →</a>
            </div>

            <div class="grid grid-cols-3 gap-3">
                @foreach([1, 2, 3] as $sNum)
                    @php $sNinja = $deployedNinjas->firstWhere('is_main', $sNum); @endphp
                    @if($sNinja && $sNinja->master)
                        <div class="p-2.5 rounded-xl bg-slate-950/60 border border-white/10 text-center">
                            <div class="w-12 h-12 rounded-xl ninja-frame-{{ $sNinja->master->grade }} bg-slate-950 overflow-hidden mx-auto mb-1.5">
                                <img src="{{ asset('images/ninja_heads/' . ($sNinja->master->xmlfile ?? 'mingren') . '_h.png') }}"
                                     alt="{{ $sNinja->master->name }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                            </div>
                            <div class="text-[11px] font-bold text-white truncate">{{ $sNinja->master->name }}</div>
                            <div class="text-[10px] font-mono text-amber-300">{{ $sNinja->master->grade }} · Lv.{{ $sNinja->level }}</div>
                        </div>
                    @else
                        <a href="{{ route('player.team') }}" class="p-2.5 rounded-xl border border-dashed border-white/15 bg-slate-950/40 hover:border-cyan-400/50 flex flex-col items-center justify-center text-center min-h-[96px]">
                            <i class="fa-solid fa-plus text-slate-500 text-xs mb-1"></i>
                            <span class="text-[10px] text-slate-500 font-bold">Slot {{ $sNum }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    <!-- Absen Harian 7 Hari (1-Klik) -->
    @if(!empty($checkin))
        <div class="glass-panel p-5 border border-amber-500/30 space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-title font-bold text-base text-white flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check text-amber-400"></i> Absen Harian 7 Hari
                    </h2>
                    <p class="text-xs text-slate-400">Login setiap hari untuk klaim hadiah gratis hingga <strong class="text-amber-300">500 Gold</strong> di Hari ke-7!</p>
                </div>

                @if(!$checkin['claimed_today'])
                    <form action="{{ route('player.checkin') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn-ninja-gold py-2 px-4 text-xs">
                            <i class="fa-solid fa-gift"></i> Klaim Hari Ke-{{ $checkin['active_day'] }}
                        </button>
                    </form>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold self-start sm:self-auto">
                        <i class="fa-solid fa-circle-check mr-1"></i> Sudah Klaim Hari Ini
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                @foreach($checkin['rewards'] as $dayNum => $rw)
                    @php
                        $isDone = $dayNum <= $checkin['completed_up_to'];
                        $isToday = !$checkin['claimed_today'] && $dayNum === $checkin['active_day'];
                    @endphp
                    <div class="p-2.5 rounded-xl border text-center space-y-1 transition-all {{ $isToday ? 'border-amber-400 bg-amber-500/15 ring-1 ring-amber-400/50' : ($isDone ? 'border-emerald-500/35 bg-emerald-500/10 opacity-80' : 'border-white/10 bg-slate-950/60') }}">
                        <div class="text-[10px] font-bold uppercase {{ $isToday ? 'text-amber-300' : ($isDone ? 'text-emerald-300' : 'text-slate-500') }}">
                            Hari {{ $dayNum }}
                        </div>
                        <div class="text-base">
                            @if($isDone)
                                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                            @else
                                <i class="fa-solid {{ $rw['icon'] }}"></i>
                            @endif
                        </div>
                        <div class="text-[11px] font-bold text-white truncate">{{ $rw['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4 Info Statistik Singkat -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Total Ninja</div>
            <div class="text-xl font-bold text-white font-mono mt-0.5">{{ number_format($totalNinjas) }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Ninja Terbaik</div>
            <div class="text-base font-bold text-pink-300 truncate mt-1">{{ $highestGradeNinja?->master?->name ?? '-' }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Menara Ujian</div>
            <div class="text-xl font-bold text-amber-300 font-mono mt-0.5">Lantai {{ $user->exam_floor }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Jaminan UR (Pity)</div>
            <div class="text-xl font-bold text-orange-300 font-mono mt-0.5">{{ $user->gacha_pity }} / 50</div>
        </div>
    </div>

    <!-- Tukar Kode Redeem & Download APK dalam 1 Baris Praktis -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-8 glass-panel p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-title font-bold text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-ticket text-amber-400"></i> Punya Kode Redeem?
                </h2>
                <p class="text-xs text-slate-400">Masukkan kode voucher untuk klaim hadiah Gold &amp; Silver.</p>
            </div>

            <form action="{{ route('player.redeem') }}" method="POST" class="flex items-center gap-2 w-full sm:w-auto">
                @csrf
                <input type="text" name="code" placeholder="Ketik kode..." required class="input-ninja text-xs font-mono uppercase w-full sm:w-44 py-2">
                <button type="submit" class="btn-ninja-gold text-xs py-2 px-4 shrink-0">Klaim</button>
            </form>
        </div>

        <a href="{{ route('player.apk') }}" class="lg:col-span-4 glass-panel p-5 hover:border-cyan-400/50 transition-all flex items-center justify-between gap-3 group">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/15 text-cyan-300 flex items-center justify-center text-lg">
                    <i class="fa-brands fa-android"></i>
                </div>
                <div>
                    <div class="font-bold text-sm text-white group-hover:text-cyan-300">Download Game APK</div>
                    <div class="text-[11px] text-slate-400">Main di Android &amp; Emulator</div>
                </div>
            </div>
            <i class="fa-solid fa-arrow-right text-xs text-slate-400 group-hover:text-cyan-300"></i>
        </a>
    </div>

</div>
@endsection
