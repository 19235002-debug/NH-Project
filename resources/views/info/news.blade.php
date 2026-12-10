@extends('layouts.public')
@section('title', 'Berita & Pengumuman - Ninja Heroes')
@section('content')
<div class="space-y-5">
    <h1 class="font-title font-bold text-2xl text-white flex items-center gap-2"><i class="fa-solid fa-newspaper text-ninja-cyan"></i> Berita & Pengumuman</h1>

    @forelse($notices as $n)
        <article class="glass-panel p-5 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-lg text-white">{{ $n->title }}</h2>
                <span class="text-[11px] text-slate-400">{{ $n->created_at ? \Illuminate\Support\Carbon::parse($n->created_at)->format('d M Y H:i') : '' }}</span>
            </div>
            <div class="text-sm text-slate-300 whitespace-pre-line leading-relaxed">{{ $n->content }}</div>
            @if(($n->reward_gold ?? 0) > 0)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-bold">
                    <i class="fa-solid fa-gem"></i> Hadiah {{ number_format($n->reward_gold) }} Gold (klaim di Dashboard)
                </span>
            @endif
        </article>
    @empty
        <div class="glass-panel p-8 text-center text-slate-400 text-sm">Belum ada pengumuman.</div>
    @endforelse

    <div>{{ $notices->links() }}</div>
</div>
@endsection

