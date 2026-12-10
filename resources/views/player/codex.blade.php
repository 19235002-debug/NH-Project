@extends('layouts.player')

@section('title', 'Ensiklopedia Ninja & Jutsu - Ninja Heroes')

@section('content')
@php
    $filters = ['cat' => $category, 'grade' => $selectedGrade, 'q' => $search];
@endphp
<div class="space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Ensiklopedia Ninja &amp; Jutsu</h1>
        <p class="text-xs text-slate-400">Daftar lengkap {{ number_format($stats['total_ninjas']) }} Ninja dan {{ number_format($stats['total_jutsus']) }} Jutsu di dalam game.</p>
    </div>

    <!-- Bar Filter Simpel -->
    <div class="glass-panel p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="inline-flex p-1 rounded-xl bg-slate-950/70 border border-white/10 self-start">
            <a href="{{ route('player.codex', ['cat' => 'ninjas', 'grade' => $selectedGrade, 'q' => $search]) }}"
               class="px-3.5 py-1.5 rounded-lg font-bold text-xs {{ $category === 'ninjas' ? 'bg-ninja-orange text-white' : 'text-slate-400 hover:text-white' }}">
                Ninja
            </a>
            <a href="{{ route('player.codex', ['cat' => 'jutsus', 'grade' => $selectedGrade, 'q' => $search]) }}"
               class="px-3.5 py-1.5 rounded-lg font-bold text-xs {{ $category === 'jutsus' ? 'bg-cyan-400 text-slate-950' : 'text-slate-400 hover:text-white' }}">
                Jutsu
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-1">
            <a href="{{ route('player.codex', ['cat' => $category, 'grade' => '', 'q' => $search]) }}"
               class="px-2.5 py-1 rounded-lg text-xs font-bold {{ empty($selectedGrade) ? 'bg-white text-slate-950' : 'bg-white/[0.04] text-slate-400 hover:text-white' }}">Semua</a>
            @foreach(['UR', 'SSS', 'SS', 'S', 'A', 'B', 'C', 'D'] as $g)
                <a href="{{ route('player.codex', ['cat' => $category, 'grade' => $g, 'q' => $search]) }}"
                   class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $selectedGrade === $g ? 'badge-grade-' . $g : 'bg-white/[0.04] text-slate-400 hover:text-white' }}">{{ $g }}</a>
            @endforeach
        </div>

        <form action="{{ route('player.codex') }}" method="GET" class="w-full lg:w-56">
            <input type="hidden" name="cat" value="{{ $category }}">
            <input type="hidden" name="grade" value="{{ $selectedGrade }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama..." class="input-ninja py-1.5 px-3 text-xs">
        </form>
    </div>

    @if($category === 'ninjas')
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
            @forelse($ninjas as $n)
                <div class="glass-panel p-3.5 space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl ninja-frame-{{ $n->grade }} bg-slate-950 overflow-hidden shrink-0">
                            <img src="{{ asset('images/ninja_heads/' . ($n->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt="{{ $n->name }}" loading="lazy" class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="min-w-0">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $n->grade }}">{{ $n->grade }}</span>
                            <h2 class="font-bold text-sm text-white truncate mt-0.5">{{ $n->name }}</h2>
                            <div class="text-[11px] text-cyan-300">{{ $n->element ?: 'Neutral' }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1 p-2 rounded-lg bg-slate-950/60 font-mono text-[11px]">
                        <div class="flex justify-between"><span class="text-slate-500">ATK</span><strong class="text-white">{{ number_format($n->base_atk) }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">DEF</span><strong class="text-white">{{ number_format($n->base_def) }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">HP</span><strong class="text-emerald-300">{{ number_format($n->base_hp) }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">AGI</span><strong class="text-cyan-300">{{ number_format($n->base_speed) }}</strong></div>
                    </div>
                </div>
            @empty
                <div class="col-span-full glass-panel p-8 text-center text-slate-400 text-xs">Tidak ditemukan.</div>
            @endforelse
        </div>
        @if($ninjas->hasPages()) <div>{{ $ninjas->appends($filters)->links() }}</div> @endif
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
            @forelse($jutsus as $j)
                <div class="glass-panel p-3.5 space-y-2">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/skills/' . ($j->icon ?? 'skill_001') . '.png') }}"
                             alt="{{ $j->name }}" loading="lazy" class="w-11 h-11 rounded-xl bg-slate-950 object-cover shrink-0"
                             onerror="this.onerror=null;this.src='{{ asset('images/skills/skill_001.png') }}';">
                        <div class="min-w-0">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $j->grade }}">{{ $j->grade }}</span>
                            <h2 class="font-bold text-sm text-white truncate mt-0.5">{{ $j->name }}</h2>
                            <div class="text-[11px] text-amber-300">{{ $j->category ?: 'Ninjutsu' }}</div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-300 line-clamp-2">{{ $j->description ?: 'Jurus Ninjutsu.' }}</p>
                </div>
            @empty
                <div class="col-span-full glass-panel p-8 text-center text-slate-400 text-xs">Tidak ditemukan.</div>
            @endforelse
        </div>
        @if($jutsus->hasPages()) <div>{{ $jutsus->appends($filters)->links() }}</div> @endif
    @endif

</div>
@endsection
