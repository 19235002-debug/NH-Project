@extends('layouts.admin')

@section('title', 'Pengumuman & Bagi Gold - GM Panel')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Pengumuman &amp; Bagi-Bagi Gold</h1>
        <p class="text-xs text-slate-400">Tulis informasi untuk pemain dan sertakan bonus Gold (bisa diklaim sendiri atau langsung masuk ke semua akun).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Form Buat Pengumuman Simpel -->
        <div class="lg:col-span-5 glass-panel p-5 border-amber-500/25 h-fit space-y-4">
            <h2 class="font-title font-bold text-base text-white">Buat Pengumuman Baru</h2>

            <form action="{{ route('admin.notices.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Judul</label>
                    <input type="text" name="title" required placeholder="Contoh: Bonus Akhir Pekan!" class="input-ninja text-xs">
                </div>

                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Isi Pesan</label>
                    <textarea name="content" rows="3" required placeholder="Tulis info update atau pesan singkat..." class="input-ninja text-xs"></textarea>
                </div>

                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 space-y-2">
                    <label class="block text-amber-300 font-bold">Bonus Gold (Isi 0 jika tanpa hadiah)</label>
                    <input type="number" name="reward_gold" id="rewardGoldInput" min="0" max="1000000" value="0" class="input-ninja font-mono font-bold text-amber-300 text-sm">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([100, 500, 1000, 5000] as $amt)
                            <button type="button" onclick="document.getElementById('rewardGoldInput').value={{ $amt }}" class="px-2 py-0.5 rounded bg-white/10 hover:bg-amber-400 hover:text-slate-950 text-[11px] font-mono text-slate-200">+{{ number_format($amt) }}</button>
                        @endforeach
                        <button type="button" onclick="document.getElementById('rewardGoldInput').value=0" class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-300 text-[11px]">0</button>
                    </div>
                </div>

                <input type="hidden" name="is_active" value="1">

                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-white/[0.04] border border-white/10 cursor-pointer">
                    <input type="checkbox" name="distribute_all" value="1">
                    <span class="text-slate-200">
                        <strong>Kirim langsung ke saldo semua pemain</strong> (tanpa perlu klik klaim)
                    </span>
                </label>

                <button type="submit" class="w-full btn-ninja-gold py-2.5 text-xs">
                    <i class="fa-solid fa-paper-plane"></i> Terbitkan Sekarang
                </button>
            </form>
        </div>

        <!-- Daftar Pengumuman -->
        <div class="lg:col-span-7 space-y-3">
            @forelse($notices as $n)
                <div class="glass-panel p-4 space-y-2.5 {{ !$n->is_active ? 'opacity-60' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-sm text-white">{{ $n->title }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $n->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-500/20 text-slate-400' }}">
                                {{ $n->is_active ? 'TAMPIL' : 'DISEMBUNYIKAN' }}
                            </span>
                            @if($n->reward_gold > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300">
                                    +{{ number_format($n->reward_gold) }} Gold ({{ number_format($n->claims_count ?? 0) }} klaim)
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($n->created_at)->format('d M Y H:i') }}</span>
                    </div>

                    <p class="text-xs text-slate-300 whitespace-pre-line leading-relaxed">{{ $n->content }}</p>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-white/[0.06]">
                        @if($n->reward_gold > 0)
                            <form action="{{ route('admin.notices.airdrop', $n->id) }}" method="POST" onsubmit="return confirm('Kirim +{{ number_format($n->reward_gold) }} Gold ke semua pemain yang belum klaim?')">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-400 text-amber-300 hover:text-slate-950 text-xs font-bold transition-all">
                                    Kirim ke Semua Akun
                                </button>
                            </form>
                        @endif
                        <form action="{{ route('admin.notices.toggle', $n->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-ninja-secondary text-xs py-1 px-2.5">
                                {{ $n->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.notices.destroy', $n->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ninja-danger py-1 px-2.5 text-xs">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="glass-panel p-10 text-center text-slate-500 text-xs">Belum ada pengumuman.</div>
            @endforelse

            @if($notices->hasPages())
                <div>{{ $notices->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
