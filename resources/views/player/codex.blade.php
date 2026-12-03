@extends('layouts.player')

@section('title', 'Shinobi Codex - Ninja Heroes')

@section('content')
@php
    $filters = ['cat' => $category, 'grade' => $selectedGrade, 'q' => $search];
@endphp
<div class="space-y-6 animate-fade-in">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-ninja-cyan/15 border border-ninja-cyan/30 text-[11px] font-bold text-cyan-300 mb-2">
                <i class="fa-solid fa-book-journal-whills"></i> Ensiklopedia Master Game
            </div>
            <h1 class="font-title font-bold text-2xl sm:text-3xl text-white tracking-tight">
                Authentic Shinobi &amp; Jutsu Codex
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Katalog resmi seluruh Shinobi dan Jutsu yang tersinkronisasi langsung dengan tabel data client APK.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono font-bold text-slate-300">
                <i class="fa-solid fa-user-ninja text-ninja-orange mr-1"></i> {{ number_format($stats['total_ninjas']) }} Shinobi
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono font-bold text-slate-300">
                <i class="fa-solid fa-scroll text-ninja-cyan mr-1"></i> {{ number_format($stats['total_jutsus']) }} Jutsu
            </span>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="glass-panel p-4 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
        <!-- Category Switcher -->
        <div class="inline-flex p-1 rounded-xl bg-slate-950/75 border border-white/10 self-start">
            <a href="{{ route('player.codex', ['cat' => 'ninjas', 'grade' => $selectedGrade, 'q' => $search]) }}"
               class="px-4 py-2 rounded-lg font-bold text-xs transition-all flex items-center gap-2 {{ $category === 'ninjas' ? 'bg-gradient-to-r from-ninja-orange to-amber-500 text-white shadow-glow-orange' : 'text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-user-ninja"></i> Shinobi Roster
            </a>
            <a href="{{ route('player.codex', ['cat' => 'jutsus', 'grade' => $selectedGrade, 'q' => $search]) }}"
               class="px-4 py-2 rounded-lg font-bold text-xs transition-all flex items-center gap-2 {{ $category === 'jutsus' ? 'bg-gradient-to-r from-cyan-400 to-sky-500 text-slate-950 shadow-glow-cyan' : 'text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-scroll"></i> Master Jutsu
            </a>
        </div>

        <!-- Grade Chips -->
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('player.codex', ['cat' => $category, 'grade' => '', 'q' => $search]) }}"
               class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ empty($selectedGrade) ? 'bg-white text-slate-950' : 'bg-white/[0.04] border border-white/10 text-slate-400 hover:text-white' }}">
                Semua
            </a>
            @foreach(['UR', 'SSS', 'SS', 'S', 'A', 'B', 'C', 'D'] as $g)
                <a href="{{ route('player.codex', ['cat' => $category, 'grade' => $g, 'q' => $search]) }}"
                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $selectedGrade === $g ? 'badge-grade-' . $g : 'bg-white/[0.04] border border-white/10 text-slate-400 hover:text-white' }}">
                    {{ $g }}
                </a>
            @endforeach
        </div>

        <!-- Search Input -->
        <form action="{{ route('player.codex') }}" method="GET" class="w-full lg:w-64">
            <input type="hidden" name="cat" value="{{ $category }}">
            <input type="hidden" name="grade" value="{{ $selectedGrade }}">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-500"></i>
                <input type="search" name="q" value="{{ $search }}"
                       placeholder="{{ $category === 'ninjas' ? 'Cari nama shinobi...' : 'Cari nama jutsu...' }}"
                       class="input-ninja pl-9 py-2 text-xs">
            </div>
        </form>
    </div>

    <!-- Catalog Grid -->
    @if($category === 'ninjas')
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @forelse($ninjas as $n)
                <article class="glass-panel glass-card-hover p-4 flex flex-col justify-between ninja-card-{{ $n->grade }} group">
                    <div>
                        <div class="flex items-center gap-3 mb-3.5">
                            <div class="w-14 h-14 rounded-2xl ninja-frame-{{ $n->grade }} bg-slate-950 overflow-hidden flex-shrink-0 group-hover:scale-105 transition-transform">
                                <img src="{{ asset('images/ninja_heads/' . ($n->xmlfile ?? 'mingren') . '_h.png') }}"
                                     alt="{{ $n->name }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                            </div>
                            <div class="min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded text-[9px] font-extrabold badge-grade-{{ $n->grade }}">
                                    GRADE {{ $n->grade }}
                                </span>
                                <h2 class="font-title font-bold text-white text-sm mt-1 truncate">{{ $n->name }}</h2>
                                <div class="text-[11px] text-cyan-300">Elemen {{ $n->element ?: 'Neutral' }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5 p-2.5 rounded-xl bg-slate-950/65 border border-white/[0.06] font-mono text-[11px] mb-3">
                            <div class="flex justify-between"><span class="text-slate-500">ATK</span><strong class="text-white">{{ number_format($n->base_atk) }}</strong></div>
                            <div class="flex justify-between"><span class="text-slate-500">DEF</span><strong class="text-white">{{ number_format($n->base_def) }}</strong></div>
                            <div class="flex justify-between"><span class="text-slate-500">HP</span><strong class="text-emerald-300">{{ number_format($n->base_hp) }}</strong></div>
                            <div class="flex justify-between"><span class="text-slate-500">AGI</span><strong class="text-cyan-300">{{ number_format($n->base_speed) }}</strong></div>
                        </div>

                        <p class="text-xs text-slate-400 line-clamp-2 leading-relaxed">
                            {{ $n->description ?: 'Shinobi otentik resmi dari database master Ninja Heroes.' }}
                        </p>
                    </div>

                    <div class="mt-3.5 pt-2.5 border-t border-white/[0.06] flex items-center justify-between text-[10px] text-slate-500 font-mono">
                        <span>Quality {{ $n->quality }}</span>
                        <span class="truncate max-w-[110px]">{{ $n->xmlfile }}</span>
                    </div>
                </article>
            @empty
                <div class="col-span-full glass-panel p-10 text-center text-slate-400 text-xs">
                    Tidak ditemukan Shinobi yang sesuai dengan filter pencarian.
                </div>
            @endforelse
        </div>

        @if($ninjas->hasPages())
            <div class="pt-2">{{ $ninjas->appends($filters)->links() }}</div>
        @endif
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @forelse($jutsus as $j)
                <article class="glass-panel glass-card-hover p-4 flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-12 h-12 rounded-xl ninja-frame-{{ $j->grade }} bg-slate-950 overflow-hidden flex-shrink-0">
                                <img src="{{ asset('images/skills/' . ($j->icon ?? 'skill_001') . '.png') }}"
                                     alt="{{ $j->name }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.src='{{ asset('images/skills/skill_001.png') }}';">
                            </div>
                            <div class="min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded text-[9px] font-extrabold badge-grade-{{ $j->grade }}">
                                    GRADE {{ $j->grade }}
                                </span>
                                <h2 class="font-title font-bold text-white text-sm mt-1 truncate">{{ $j->name }}</h2>
                                <div class="text-[11px] text-amber-300">{{ $j->category ?: 'Ninjutsu' }}</div>
                            </div>
                        </div>

                        <p class="text-xs text-slate-300 line-clamp-3 leading-relaxed mb-3">
                            {{ $j->description ?: 'Teknik Ninjutsu legendaris.' }}
                        </p>
                    </div>

                    <div class="pt-2.5 border-t border-white/[0.06] flex items-center justify-between text-[10px] text-slate-500 font-mono">
                        <span>Proc {{ $j->probability ?? 100 }}%</span>
                        <span>ID #{{ $j->id }}</span>
                    </div>
                </article>
            @empty
                <div class="col-span-full glass-panel p-10 text-center text-slate-400 text-xs">
                    Tidak ditemukan Jutsu yang sesuai dengan filter pencarian.
                </div>
            @endforelse
        </div>

        @if($jutsus->hasPages())
            <div class="pt-2">{{ $jutsus->appends($filters)->links() }}</div>
        @endif
    @endif

</div>
@endsection
