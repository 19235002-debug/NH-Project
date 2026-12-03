@extends('layouts.admin')

@section('title', 'Pengaturan Rate Gacha - GM Console')

@section('content')
<div class="space-y-6 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-title font-bold text-2xl text-white tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-percent text-amber-400"></i>
                <span>Pengaturan Persentase Drop Gacha</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Atur bobot persentase keluarnya tiap Grade untuk Rekrutmen Shinobi maupun Sekolah Jutsu/Summon/Bijuu.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($pools as $poolKey => $meta)
            @php
                $poolRates = $rates[$poolKey] ?? [];
                $totalPct = array_sum($poolRates);
            @endphp
            <section class="glass-panel p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-white/[0.08] pb-3.5">
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider {{ $meta['category'] === 'Ninja' ? 'bg-ninja-orange/20 text-orange-300 border border-ninja-orange/35' : 'bg-ninja-cyan/20 text-cyan-300 border border-ninja-cyan/35' }} mb-1">
                            Pool {{ $meta['category'] }}
                        </span>
                        <h2 class="font-title font-bold text-base text-white">{{ $meta['title'] }}</h2>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-slate-950/70 border border-white/10 text-amber-300">
                        Total: {{ number_format($totalPct, 1) }}%
                    </span>
                </div>

                <form action="{{ route('admin.gacha-rates.update', $poolKey) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($poolRates as $grade => $val)
                            <label class="block">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold badge-grade-{{ $grade }} mb-1.5">
                                    GRADE {{ $grade }}
                                </span>
                                <div class="relative">
                                    <input type="number"
                                           name="rates[{{ $grade }}]"
                                           value="{{ $val }}"
                                           step="0.1"
                                           min="0"
                                           max="1000"
                                           class="input-ninja text-xs font-mono pr-7">
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-500 font-mono">%</span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/[0.06]">
                        <button type="submit" class="btn-ninja-gold text-xs py-2 px-4">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Rate
                        </button>
                </form>

                        <form action="{{ route('admin.gacha-rates.reset', $poolKey) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="btn-ninja-secondary text-xs py-2 px-3">
                                <i class="fa-solid fa-rotate-left"></i> Reset Default
                            </button>
                        </form>
                    </div>
            </section>
        @endforeach
    </div>

</div>
@endsection

