@extends('layouts.player')

@section('title', 'PvP Arena - Ninja Heroes')

@section('content')
@php
    /** @var \App\Models\User $user */
    /** @var array{user: \App\Models\User, combat: \Illuminate\Support\Collection, bonus: array, team_cp: int} $myProfile */
@endphp
<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">PvP Arena (Duel Pemain)</h1>
            <p class="text-xs text-slate-400">Lawan tim pemain lain untuk mengumpulkan <strong class="text-amber-300">Poin Arena</strong> (sinkron in-game APK) &amp; hadiah Gold. Biaya: 5 Stamina.</p>
        </div>

        <div class="flex items-center gap-2 text-xs font-mono shrink-0">
            <span class="px-3 py-1.5 rounded-xl bg-amber-500/15 border border-amber-500/35 text-amber-300 font-bold">
                Poin Arena: {{ number_format($myPoints) }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-slate-200 font-bold">
                Tim Kamu: {{ number_format($myProfile['team_cp']) }} CP
            </span>
        </div>
    </div>

    <!-- Hasil Duel Terbaru -->
    @if(session('pvp_result'))
        @php $res = session('pvp_result'); @endphp
        <div class="glass-panel p-5 border {{ $res['won'] ? 'border-emerald-500/50 bg-emerald-500/10' : 'border-rose-500/50 bg-rose-500/10' }} space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base {{ $res['won'] ? 'text-emerald-300' : 'text-rose-300' }}">
                    {{ $res['won'] ? 'MENANG DUEL!' : 'KALAH DUEL' }} vs {{ $res['opponent'] }}
                </h2>
                <div class="text-xs font-mono font-bold">
                    <span class="{{ $res['points_delta'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                        {{ $res['points_delta'] >= 0 ? '+' : '' }}{{ $res['points_delta'] }} Poin Arena
                    </span>
                    @if($res['reward_gold'] > 0)
                        <span class="text-amber-300 ml-2">+{{ $res['reward_gold'] }} Gold</span>
                    @endif
                    <span class="text-slate-300 ml-2">+{{ number_format($res['reward_silver']) }} Silver</span>
                </div>
            </div>
            <details class="text-xs">
                <summary class="cursor-pointer text-slate-300 hover:text-white font-semibold">Lihat rincian pertarungan</summary>
                <div class="mt-2 p-3 rounded-xl bg-slate-950/80 font-mono text-[11px] max-h-48 overflow-y-auto space-y-1">
                    @foreach($res['logs'] as $l)
                        @if($l['round'] > 0)
                            <div class="text-amber-300 font-bold">Ronde {{ $l['round'] }}</div>
                        @endif
                        @foreach($l['actions'] as $act)
                            <div class="text-slate-300 pl-2">› {{ $act }}</div>
                        @endforeach
                    @endforeach
                </div>
            </details>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- Kolom Kiri: Daftar Lawan -->
        <div class="lg:col-span-8 space-y-3">
            <h2 class="font-title font-bold text-base text-white">Pilih Lawan Duel</h2>

            @if($opponents->isEmpty())
                <div class="glass-panel p-8 text-center text-xs text-slate-400">Belum ada pemain lain dengan formasi ninja aktif.</div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($opponents as $opp)
                        @php $oppUser = $opp['user']; @endphp
                        <div class="glass-panel p-4 flex flex-col justify-between space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-white truncate">{{ $oppUser->username }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        Lv.{{ $oppUser->level }} · <span class="text-amber-300">{{ number_format($opp['arena_points']) }} Poin</span>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-lg bg-white/[0.06] text-[11px] font-mono font-bold text-cyan-300 shrink-0">
                                    {{ number_format($opp['team_cp']) }} CP
                                </span>
                            </div>

                            <!-- Preview 3 Ninja Lawan -->
                            <div class="flex items-center gap-2">
                                @foreach($opp['combat']->take(3) as $cn)
                                    @php $cm = $cn->master; @endphp
                                    <div class="flex items-center gap-1.5 px-2 py-1 rounded-lg bg-slate-950/70 border border-white/5 text-[10px] min-w-0">
                                        <img src="{{ asset('images/ninja_heads/' . ($cm->xmlfile ?? 'mingren') . '_h.png') }}"
                                             class="w-6 h-6 rounded object-cover shrink-0"
                                             onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                                        <span class="truncate text-slate-200 max-w-[70px]">{{ $cm->name ?? 'Ninja' }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <form action="{{ route('player.pvp.challenge', $oppUser->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full btn-ninja-primary py-2 text-xs">
                                    <i class="fa-solid fa-swords"></i> Tantang Duel (5 Stamina)
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Top 10 Poin Arena & Riwayat Duel -->
        <div class="lg:col-span-4 space-y-4">
            <section class="glass-panel p-4 space-y-2.5">
                <h2 class="font-title font-bold text-sm text-white flex items-center gap-2">
                    <i class="fa-solid fa-trophy text-amber-400"></i> Top 10 Poin Arena
                </h2>
                <div class="space-y-1.5">
                    @foreach($topArena as $idx => $row)
                        <div class="p-2 rounded-lg bg-slate-950/60 border {{ $row->id === $user->id ? 'border-amber-400/60' : 'border-white/5' }} flex items-center justify-between text-xs">
                            <span class="truncate text-white font-semibold">{{ $idx + 1 }}. {{ $row->username }}</span>
                            <span class="font-mono font-bold text-amber-300">{{ number_format($row->arena_points ?? 0) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="glass-panel p-4 space-y-2.5">
                <h2 class="font-title font-bold text-sm text-white">Riwayat Duel Terakhir</h2>
                @if($recentMatches->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada riwayat duel.</p>
                @else
                    <div class="space-y-1.5 text-xs">
                        @foreach($recentMatches as $m)
                            @php $iWon = (int) $m->winner_id === (int) $user->id; @endphp
                            <div class="p-2 rounded-lg bg-slate-950/60 border border-white/5 flex items-center justify-between gap-2">
                                <span class="truncate text-slate-300">
                                    {{ $m->attacker_name }} vs {{ $m->defender_name }}
                                </span>
                                <span class="font-bold shrink-0 {{ $iWon ? 'text-emerald-300' : 'text-rose-300' }}">
                                    {{ $iWon ? 'Menang' : 'Kalah' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

    </div>
</div>
@endsection

