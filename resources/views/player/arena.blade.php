@extends('layouts.player')

@section('title', 'Menara Ujian & Arena - Ninja Heroes')

@section('content')
<div class="space-y-6 animate-fade-in">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-[11px] font-bold text-amber-300 mb-2">
                <i class="fa-solid fa-khanda"></i> Tantangan Menara Ujian
            </div>
            <h1 class="font-title font-bold text-2xl sm:text-3xl text-white tracking-tight">
                Ninja Exam Tower
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Uji ketangguhan formasi Shinobi Anda di setiap lantai penjaga untuk memperoleh Silver, Gold, dan EXP Desa.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="px-3.5 py-2 rounded-xl bg-amber-500/15 border border-amber-500/35 text-amber-300 font-mono font-bold text-xs">
                <i class="fa-solid fa-layer-group mr-1"></i> Target Saat Ini: Floor {{ $currentFloor }}
            </span>
            <span class="px-3.5 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-bolt text-amber-400 mr-1"></i> 10 Stamina / Laga
            </span>
        </div>
    </div>

    <!-- Battle Result Log Card -->
    @if(session('battle_result'))
        @php $res = session('battle_result'); @endphp
        <div class="glass-panel p-5 sm:p-6 border-2 {{ $res['won'] ? 'border-emerald-500/50 bg-emerald-500/[0.06]' : 'border-rose-500/50 bg-rose-500/[0.06]' }}">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3.5 border-b border-white/10 mb-4">
                <h2 class="font-title font-bold text-base sm:text-lg {{ $res['won'] ? 'text-emerald-300' : 'text-rose-300' }} flex items-center gap-2.5">
                    <i class="fa-solid {{ $res['won'] ? 'fa-trophy text-amber-400' : 'fa-skull text-rose-400' }}"></i>
                    <span>Laporan Pertempuran · Lantai {{ $res['floor'] }} vs {{ $res['boss'] }}</span>
                </h2>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $res['won'] ? 'bg-emerald-400 text-slate-950' : 'bg-rose-500 text-white' }}">
                    {{ $res['won'] ? 'VICTORY' : 'DEFEAT' }}
                </span>
            </div>

            <div class="space-y-2 max-h-60 overflow-y-auto p-3.5 rounded-xl bg-slate-950/80 font-mono text-xs border border-white/[0.07]">
                @foreach($res['logs'] as $l)
                    <div class="text-amber-300 font-bold border-b border-white/[0.05] pb-1 pt-1 first:pt-0">ROUND {{ $l['round'] }}</div>
                    @foreach($l['actions'] as $act)
                        <div class="text-slate-300 pl-2 leading-relaxed">› {{ $act }}</div>
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif

    <!-- Floors Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($floors as $f)
            @php
                $isCleared = ($f->floor < $currentFloor);
                $isCurrent = ($f->floor == $currentFloor);
                $isLocked = ($f->floor > $currentFloor);
                $enemy = $f->enemy;
            @endphp
            <div class="glass-panel p-5 flex flex-col justify-between transition-all {{ $isCurrent ? 'border-ninja-orange/70 ring-1 ring-ninja-orange/30 bg-ninja-orange/[0.05]' : ($isCleared ? 'border-emerald-500/35' : 'opacity-65') }}">
                <div>
                    <!-- Top Status Row -->
                    <div class="flex items-center justify-between mb-4">
                        <span class="px-3 py-1 rounded-xl text-xs font-mono font-bold {{ $isCurrent ? 'bg-gradient-to-r from-ninja-orange to-amber-500 text-white shadow-glow-orange' : ($isCleared ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/35' : 'bg-white/5 text-slate-500') }}">
                            FLOOR {{ $f->floor }}
                        </span>
                        @if($isCleared)
                            <span class="text-xs font-bold text-emerald-400 inline-flex items-center gap-1">
                                <i class="fa-solid fa-circle-check"></i> Selesai
                            </span>
                        @elseif($isCurrent)
                            <span class="text-xs font-bold text-orange-300 inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-ninja-orange animate-ping"></span> Target Aktif
                            </span>
                        @else
                            <span class="text-xs text-slate-500 inline-flex items-center gap-1">
                                <i class="fa-solid fa-lock"></i> Terkunci
                            </span>
                        @endif
                    </div>

                    <!-- Guardian Boss -->
                    <div class="flex items-center gap-3.5 mb-4">
                        <div class="w-14 h-14 rounded-2xl ninja-frame-{{ $enemy->grade ?? 'B' }} bg-slate-950 overflow-hidden flex-shrink-0 shadow-md">
                            <img src="{{ asset('images/ninja_heads/' . ($enemy->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt=""
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Guardian Boss · Lv. {{ $f->enemy_level ?: ($f->floor * 5) }}</div>
                            <h3 class="font-title font-bold text-white text-sm sm:text-base truncate">{{ $f->enemy_name ?: 'Ninja Guardian' }}</h3>
                            <span class="inline-block px-2 py-0.5 rounded text-[9px] font-extrabold badge-grade-{{ $enemy->grade ?? 'B' }} mt-0.5">
                                GRADE {{ $enemy->grade ?? 'B' }}
                            </span>
                        </div>
                    </div>

                    <!-- Rewards -->
                    <div class="p-3 rounded-xl bg-slate-950/65 border border-white/[0.06] text-xs font-mono space-y-1.5 mb-4">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400 font-sans text-[11px]">Silver</span>
                            <span class="text-slate-200 font-semibold">+{{ number_format($f->reward_silver ?: (2000 + $f->floor * 100)) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400 font-sans text-[11px]">Gold</span>
                            <span class="text-amber-300 font-bold">+{{ number_format($f->reward_gold) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400 font-sans text-[11px]">EXP Desa</span>
                            <span class="text-cyan-300 font-semibold">+{{ number_format(($f->reward_exp ?: $f->reward_rxp) ?: (50 + $f->floor * 25)) }}</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('player.arena.challenge', $f->floor) }}" method="POST">
                    @csrf
                    <button type="submit" {{ $isLocked ? 'disabled' : '' }} class="w-full py-2.5 rounded-xl font-bold text-xs transition-all flex items-center justify-center gap-2 {{ $isCurrent ? 'btn-ninja-primary' : ($isCleared ? 'btn-ninja-secondary' : 'bg-white/[0.03] border border-white/5 text-slate-600 cursor-not-allowed') }}">
                        <i class="fa-solid fa-khanda"></i>
                        <span>{{ $isCurrent ? 'Tantang Lantai Ini' : ($isCleared ? 'Latih Ulang' : 'Belum Terbuka') }}</span>
                    </button>
                </form>
            </div>
        @endforeach
    </div>

</div>
@endsection
