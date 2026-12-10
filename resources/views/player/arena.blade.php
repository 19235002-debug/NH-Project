@extends('layouts.player')

@section('title', 'Menara Ujian - Ninja Heroes')

@section('content')
@php
    $activeFloorObj = $floors->firstWhere('floor', $currentFloor) ?? $floors->last();
@endphp
<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Menara Ujian Shinobi</h1>
            <p class="text-xs text-slate-400">Kalahkan penjaga tiap lantai untuk dapat Gold, Silver, dan EXP (10 Stamina / laga).</p>
        </div>
        <span class="px-3.5 py-1.5 rounded-xl bg-amber-500/15 border border-amber-500/35 text-amber-300 font-mono font-bold text-xs self-start sm:self-auto">
            Target Saat Ini: Lantai {{ $currentFloor }}
        </span>
    </div>

    <!-- Hasil Pertarungan Terbaru -->
    @if(session('battle_result'))
        @php $res = session('battle_result'); @endphp
        <div class="glass-panel p-5 border {{ $res['won'] ? 'border-emerald-500/50 bg-emerald-500/10' : 'border-rose-500/50 bg-rose-500/10' }} space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base {{ $res['won'] ? 'text-emerald-300' : 'text-rose-300' }}">
                    {{ $res['won'] ? 'MENANG!' : 'KALAH' }} — Lantai {{ $res['floor'] }} vs {{ $res['boss'] }}
                </h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $res['won'] ? 'bg-emerald-400 text-slate-950' : 'bg-rose-500 text-white' }}">
                    {{ $res['won'] ? 'VICTORY' : 'DEFEAT' }}
                </span>
            </div>
            <details class="text-xs">
                <summary class="cursor-pointer text-slate-300 hover:text-white font-semibold">Lihat rincian jalannya pertarungan</summary>
                <div class="mt-2 p-3 rounded-xl bg-slate-950/80 font-mono text-[11px] max-h-48 overflow-y-auto space-y-1">
                    @foreach($res['logs'] as $l)
                        <div class="text-amber-300 font-bold">Ronde {{ $l['round'] }}</div>
                        @foreach($l['actions'] as $act)
                            <div class="text-slate-300 pl-2">› {{ $act }}</div>
                        @endforeach
                    @endforeach
                </div>
            </details>
        </div>
    @endif

    <!-- Kartu Tantang Cepat Lantai Aktif (Tidak perlu scroll jauh!) -->
    @if($activeFloorObj && $activeFloorObj->floor == $currentFloor)
        @php $actEnemy = $activeFloorObj->enemy; @endphp
        <div class="glass-panel p-5 sm:p-6 border-2 border-ninja-orange/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl ninja-frame-{{ $actEnemy->grade ?? 'B' }} bg-slate-950 overflow-hidden shrink-0">
                    <img src="{{ asset('images/ninja_heads/' . ($actEnemy->xmlfile ?? 'mingren') . '_h.png') }}"
                         alt=""
                         class="w-full h-full object-cover"
                         onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                </div>
                <div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-ninja-orange text-white">LANTAI {{ $activeFloorObj->floor }} (AKTIF)</span>
                    <h2 class="font-title font-bold text-lg text-white mt-1">{{ $activeFloorObj->enemy_name ?: 'Penjaga Menara' }}</h2>
                    <div class="text-xs text-slate-300 font-mono mt-0.5">
                        Hadiah: <span class="text-amber-300 font-bold">+{{ number_format($activeFloorObj->reward_gold) }} Gold</span> ·
                        +{{ number_format($activeFloorObj->reward_silver ?: (2000 + $activeFloorObj->floor * 100)) }} Silver
                    </div>
                </div>
            </div>

            <form action="{{ route('player.arena.challenge', $activeFloorObj->floor) }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="w-full sm:w-auto btn-ninja-primary py-3 px-6 text-sm">
                    <i class="fa-solid fa-khanda"></i> Lawan Sekarang
                </button>
            </form>
        </div>
    @endif

    <!-- Daftar Seluruh Lantai -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($floors as $f)
            @php
                $isCleared = ($f->floor < $currentFloor);
                $isCurrent = ($f->floor == $currentFloor);
                $isLocked = ($f->floor > $currentFloor);
                $enemy = $f->enemy;
            @endphp
            <div class="glass-panel p-4 flex flex-col justify-between space-y-3 {{ $isCurrent ? 'border-ninja-orange/60' : ($isLocked ? 'opacity-55' : '') }}">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-xl ninja-frame-{{ $enemy->grade ?? 'B' }} bg-slate-950 overflow-hidden shrink-0">
                            <img src="{{ asset('images/ninja_heads/' . ($enemy->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt=""
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11px] font-mono font-bold {{ $isCurrent ? 'text-orange-300' : ($isCleared ? 'text-emerald-400' : 'text-slate-500') }}">
                                Lantai {{ $f->floor }} {{ $isCleared ? '· Selesai' : '' }}
                            </div>
                            <div class="font-bold text-sm text-white truncate">{{ $f->enemy_name ?: 'Ninja Guardian' }}</div>
                            <div class="text-[11px] font-mono text-amber-300">+{{ number_format($f->reward_gold) }} Gold · +{{ number_format($f->reward_silver ?: (2000 + $f->floor * 100)) }} Silver</div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('player.arena.challenge', $f->floor) }}" method="POST">
                    @csrf
                    <button type="submit" {{ $isLocked ? 'disabled' : '' }} class="w-full py-2 rounded-xl font-bold text-xs transition-all {{ $isCurrent ? 'btn-ninja-primary' : ($isCleared ? 'btn-ninja-secondary' : 'bg-white/[0.03] text-slate-600 cursor-not-allowed') }}">
                        {{ $isCurrent ? 'Lawan Lantai Ini' : ($isCleared ? 'Lawan Ulang' : 'Terkunci') }}
                    </button>
                </form>
            </div>
        @endforeach
    </div>

</div>
@endsection
