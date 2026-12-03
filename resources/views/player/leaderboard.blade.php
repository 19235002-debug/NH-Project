@extends('layouts.player')

@section('title', 'Peringkat Shinobi - Ninja Heroes')

@section('content')
<div class="space-y-6 animate-fade-in">

    <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-[11px] font-bold text-amber-300 mb-2">
            <i class="fa-solid fa-trophy"></i> Hall of Fame Desa Konoha
        </div>
        <h1 class="font-title font-bold text-2xl sm:text-3xl text-white tracking-tight">
            Peringkat Shinobi Terbaik
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1">
            Daftar 20 Shinobi teratas berdasarkan Level Desa, Lantai Menara Ujian, dan Koleksi Ninja.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- 1. Top Level Desa -->
        <section class="glass-panel p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                <h2 class="font-title font-bold text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-ranking-star text-ninja-orange"></i> Top Level Desa
                </h2>
            </div>
            <div class="space-y-2">
                @foreach($topLevels as $idx => $row)
                    <div class="p-3 rounded-xl bg-slate-950/60 border {{ $row->id === Auth::id() ? 'border-ninja-orange/60' : 'border-white/[0.06]' }} flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center font-mono font-bold text-[11px] {{ $idx === 0 ? 'bg-amber-400 text-slate-950' : ($idx === 1 ? 'bg-slate-300 text-slate-950' : ($idx === 2 ? 'bg-orange-500 text-white' : 'bg-white/5 text-slate-400')) }}">
                                {{ $idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-white truncate">{{ $row->username }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">VIP {{ $row->vip_level }}</div>
                            </div>
                        </div>
                        <span class="font-mono font-bold text-amber-300">Lv. {{ $row->level }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 2. Top Menara Ujian -->
        <section class="glass-panel p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                <h2 class="font-title font-bold text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-dungeon text-ninja-cyan"></i> Top Menara Ujian
                </h2>
            </div>
            <div class="space-y-2">
                @foreach($topExams as $idx => $row)
                    <div class="p-3 rounded-xl bg-slate-950/60 border {{ $row->id === Auth::id() ? 'border-ninja-cyan/60' : 'border-white/[0.06]' }} flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center font-mono font-bold text-[11px] {{ $idx === 0 ? 'bg-amber-400 text-slate-950' : ($idx === 1 ? 'bg-slate-300 text-slate-950' : ($idx === 2 ? 'bg-orange-500 text-white' : 'bg-white/5 text-slate-400')) }}">
                                {{ $idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-white truncate">{{ $row->username }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">Lv. {{ $row->level }}</div>
                            </div>
                        </div>
                        <span class="font-mono font-bold text-cyan-300">Floor {{ $row->exam_floor }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 3. Top Kolektor Shinobi -->
        <section class="glass-panel p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                <h2 class="font-title font-bold text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-users text-pink-400"></i> Top Koleksi Ninja
                </h2>
            </div>
            <div class="space-y-2">
                @foreach($topCollectors as $idx => $row)
                    <div class="p-3 rounded-xl bg-slate-950/60 border {{ $row->id === Auth::id() ? 'border-pink-500/60' : 'border-white/[0.06]' }} flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center font-mono font-bold text-[11px] {{ $idx === 0 ? 'bg-amber-400 text-slate-950' : ($idx === 1 ? 'bg-slate-300 text-slate-950' : ($idx === 2 ? 'bg-orange-500 text-white' : 'bg-white/5 text-slate-400')) }}">
                                {{ $idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-white truncate">{{ $row->username }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">Lv. {{ $row->level }}</div>
                            </div>
                        </div>
                        <span class="font-mono font-bold text-pink-300">{{ number_format($row->player_ninjas_count) }} Unit</span>
                    </div>
                @endforeach
            </div>
        </section>

    </div>

</div>
@endsection

