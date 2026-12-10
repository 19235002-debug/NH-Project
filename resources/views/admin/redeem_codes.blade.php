@extends('layouts.admin')

@section('title', 'Kode Redeem - GM Panel')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Voucher &amp; Kode Redeem</h1>
        <p class="text-xs text-slate-400">Buat kode hadiah Gold &amp; Silver yang bisa ditukar pemain di Web maupun di dalam Game APK.</p>
    </div>

    <!-- Form Buat Kode Cepat -->
    <div class="glass-panel p-5 border-amber-500/25">
        <form action="{{ route('admin.redeem-codes.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-semibold text-slate-300">Kode Voucher</label>
                    <button type="button" onclick="genRandomCode()" class="text-[11px] text-cyan-300 hover:underline">Acak Kode</button>
                </div>
                <input type="text" name="code" id="redeemCodeInput" value="{{ old('code') }}" placeholder="CONTOH: BONUS2026" required class="input-ninja text-xs font-mono uppercase">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Hadiah Gold</label>
                <input type="number" name="reward_gold" value="{{ old('reward_gold', 500) }}" min="0" required class="input-ninja text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Hadiah Silver</label>
                <input type="number" name="reward_silver" value="{{ old('reward_silver', 100000) }}" min="0" required class="input-ninja text-xs font-mono">
            </div>

            <button type="submit" class="btn-ninja-gold text-xs py-2.5">
                <i class="fa-solid fa-plus"></i> Buat Kode Baru
            </button>
        </form>
    </div>

    <!-- Daftar Kode -->
    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.03] text-slate-400 text-[11px] uppercase">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Isi Hadiah</th>
                        <th class="py-3 px-4">Dipakai</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($codes as $c)
                        <tr class="hover:bg-white/[0.02]">
                            <td class="py-3 px-4">
                                <button type="button" onclick="navigator.clipboard?.writeText('{{ $c->code }}')" class="font-mono font-bold text-amber-300 text-sm hover:underline" title="Klik untuk salin">
                                    {{ $c->code }} <i class="fa-regular fa-copy text-[10px] text-slate-500 ml-1"></i>
                                </button>
                            </td>
                            <td class="py-3 px-4 font-mono">
                                <span class="text-amber-300 font-bold">+{{ number_format($c->reward_gold) }} Gold</span>
                                <span class="text-slate-400 ml-2">+{{ number_format($c->reward_silver) }} Silver</span>
                            </td>
                            <td class="py-3 px-4 font-mono text-cyan-300">{{ number_format($c->claims_count) }}x</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $c->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-500/20 text-slate-400' }}">
                                    {{ $c->is_active ? 'AKTIF' : 'MATI' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="{{ route('admin.redeem-codes.toggle', $c->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-ninja-secondary text-xs py-1.5 px-3">
                                            {{ $c->is_active ? 'Matikan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.redeem-codes.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kode {{ $c->code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ninja-danger py-1.5 px-2.5">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 text-slate-500">Belum ada kode redeem.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
function genRandomCode() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let out = 'NH-';
    for (let i = 0; i < 6; i++) out += chars[Math.floor(Math.random() * chars.length)];
    document.getElementById('redeemCodeInput').value = out;
}
</script>
@endpush
@endsection
