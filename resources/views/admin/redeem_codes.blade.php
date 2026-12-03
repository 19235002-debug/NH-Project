@extends('layouts.admin')

@section('title', 'Manajemen Kode Redeem - GM Console')

@section('content')
<div class="space-y-6 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-title font-bold text-2xl text-white tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-ticket text-amber-400"></i>
                <span>Manajemen Kode Redeem</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Buat dan kelola kode hadiah (Gold &amp; Silver) yang dapat diklaim pemain langsung di dalam game APK.
            </p>
        </div>

        <span class="px-3.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono font-bold text-slate-300 self-start sm:self-auto">
            Total Kode: <strong class="text-amber-300">{{ $codes->count() }}</strong>
        </span>
    </div>

    <!-- Create Redeem Code Card -->
    <div class="glass-panel p-5 sm:p-6 border-amber-500/25">
        <h2 class="font-title font-bold text-base text-amber-300 flex items-center gap-2 mb-4">
            <i class="fa-solid fa-plus-circle"></i> Buat Kode Redeem Baru
        </h2>

        <form action="{{ route('admin.redeem-codes.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Kode Redeem (Huruf/Angka)</label>
                <input type="text" name="code" value="{{ old('code') }}" placeholder="Contoh: EVENT2026" required class="input-ninja text-xs font-mono uppercase">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Hadiah Gold</label>
                <input type="number" name="reward_gold" value="{{ old('reward_gold', 500) }}" min="0" required class="input-ninja text-xs font-mono">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Hadiah Silver</label>
                <input type="number" name="reward_silver" value="{{ old('reward_silver', 100000) }}" min="0" required class="input-ninja text-xs font-mono">
            </div>

            <div class="lg:col-span-2">
                <button type="submit" class="w-full btn-ninja-gold text-xs py-2.5">
                    <i class="fa-solid fa-plus"></i> Buat Kode
                </button>
            </div>
        </form>
    </div>

    <!-- Redeem Codes Table -->
    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.03] text-slate-400 text-[11px] uppercase tracking-wider font-mono">
                        <th class="py-3.5 px-4">Kode</th>
                        <th class="py-3.5 px-4">Hadiah Gold</th>
                        <th class="py-3.5 px-4">Hadiah Silver</th>
                        <th class="py-3.5 px-4">Total Klaim</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($codes as $c)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-amber-300 text-sm">{{ $c->code }}</td>
                            <td class="py-3.5 px-4 font-mono text-amber-300 font-bold">+{{ number_format($c->reward_gold) }} G</td>
                            <td class="py-3.5 px-4 font-mono text-slate-200">+{{ number_format($c->reward_silver) }} S</td>
                            <td class="py-3.5 px-4 font-mono text-cyan-300">{{ number_format($c->claims_count) }} Pemain</td>
                            <td class="py-3.5 px-4">
                                @if($c->is_active)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-300 border border-emerald-500/35">AKTIF</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-500/15 text-slate-400 border border-slate-500/30">NONAKTIF</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <form action="{{ route('admin.redeem-codes.toggle', $c->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-ninja-secondary text-xs py-1.5 px-3">
                                            {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.redeem-codes.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kode redeem {{ $c->code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ninja-danger py-1.5 px-3">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-500">Belum ada kode redeem.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

