@extends('layouts.admin')

@section('title', 'Peluang Gacha - GM Panel')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Atur Peluang (Rate) Gacha</h1>
        <p class="text-xs text-slate-400">Ubah persentase keluarnya tiap Grade Ninja atau Jutsu, lalu klik Simpan.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        @foreach($pools as $poolKey => $meta)
            @php
                $poolRates = $rates[$poolKey] ?? [];
                $totalPct = array_sum($poolRates);
            @endphp
            <section class="glass-panel p-5 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/[0.08]">
                    <div>
                        <span class="text-[10px] font-bold uppercase {{ $meta['category'] === 'Ninja' ? 'text-orange-300' : 'text-cyan-300' }}">{{ $meta['category'] }}</span>
                        <h2 class="font-title font-bold text-base text-white">{{ $meta['title'] }}</h2>
                    </div>
                    <form action="{{ route('admin.gacha-rates.reset', $poolKey) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-[11px] text-slate-400 hover:text-white underline">
                            Reset Default
                        </button>
                    </form>
                </div>

                <form action="{{ route('admin.gacha-rates.update', $poolKey) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                        @foreach($poolRates as $grade => $val)
                            <label class="block p-2.5 rounded-xl bg-slate-950/60 border border-white/5">
                                <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-extrabold badge-grade-{{ $grade }} mb-1.5">
                                    {{ $grade }}
                                </span>
                                <div class="relative">
                                    <input type="number" name="rates[{{ $grade }}]" value="{{ $val }}" step="0.1" min="0" max="1000" class="input-ninja text-xs font-mono py-1.5 pr-6">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-slate-500">%</span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-white/[0.06]">
                        <span class="text-xs text-slate-400">Total Bobot: <strong class="text-amber-300 font-mono">{{ number_format($totalPct, 1) }}%</strong></span>
                        <button type="submit" class="btn-ninja-gold text-xs py-2 px-4">
                            <i class="fa-solid fa-check"></i> Simpan Rate
                        </button>
                    </div>
                </form>
            </section>
        @endforeach
    </div>

</div>
@endsection
