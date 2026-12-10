@extends('layouts.admin')

@section('title', 'Daftar Server Game - GM Panel')

@section('content')
@php
    $firstServer = $servers->first();
    $defaultHost = $firstServer->host ?? env('GAME_HOST', '127.0.0.1');
    $defaultPort = $firstServer->port ?? env('GAME_PUBLIC_WS_PORT', 8080);
    $stateTags = [
        'smooth' => ['label' => 'Lancar (Smooth)', 'badge' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35'],
        'new' => ['label' => 'Baru (New)', 'badge' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/35'],
        'hot' => ['label' => 'Ramai (Hot)', 'badge' => 'bg-orange-500/15 text-orange-300 border-orange-500/35'],
        'busy' => ['label' => 'Penuh (Busy)', 'badge' => 'bg-amber-500/15 text-amber-300 border-amber-500/35'],
        'maintenance' => ['label' => 'Maintenance', 'badge' => 'bg-rose-500/15 text-rose-300 border-rose-500/35'],
    ];
@endphp

<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Daftar Dunia Server (S1, S2, ...)</h1>
            <p class="text-xs text-slate-400">Atur status Online / Maintenance yang tampil di layar pemilihan server dalam APK.</p>
        </div>
        <a href="{{ route('admin.endpoints') }}" class="btn-ninja-secondary text-xs py-2 px-3.5">
            <i class="fa-solid fa-globe text-cyan-300"></i> Pindah IP / Domain Hosting
        </a>
    </div>

    <!-- Daftar Kartu Server Aktif -->
    <div class="space-y-3">
        @forelse($servers as $srv)
            @php $tagMeta = $stateTags[$srv->state_tag] ?? $stateTags['smooth']; @endphp
            <div class="glass-panel p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono font-bold text-amber-300">S{{ $srv->id }}</span>
                        <span class="font-bold text-base text-white">{{ $srv->name }}</span>
                        @if($srv->status)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/35">ONLINE</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-300 border border-rose-500/35">MAINTENANCE</span>
                        @endif
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $tagMeta['badge'] }}">{{ $tagMeta['label'] }}</span>
                    </div>
                    <div class="text-xs text-slate-400 font-mono">
                        Host: {{ $srv->host }}:{{ $srv->port }} · {{ number_format($srv->player_count) }} Karakter Terdaftar
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <form action="{{ route('admin.servers.toggle', $srv->id) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="btn-ninja-secondary text-xs py-2 px-3.5">
                            <i class="fa-solid fa-power-off"></i>
                            {{ $srv->status ? 'Jadikan Maintenance' : 'Nyalakan Online' }}
                        </button>
                    </form>
                    @if($srv->id != 1)
                        <form action="{{ route('admin.servers.destroy', $srv->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus server {{ $srv->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ninja-danger py-2 px-3 text-xs">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="glass-panel p-8 text-center text-slate-500 text-xs">Belum ada server terdaftar.</div>
        @endforelse
    </div>

    <!-- Form Tambah Server Baru (Dilipat rapi agar halaman bersih) -->
    <details class="glass-panel group">
        <summary class="p-4 sm:px-5 cursor-pointer list-none flex items-center justify-between text-xs font-bold text-amber-300 hover:text-amber-200">
            <span class="flex items-center gap-2"><i class="fa-solid fa-plus-circle"></i> Buka Server Baru (Misal: S2 - Sunagakure)</span>
            <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="px-5 pb-5 pt-3 border-t border-white/10">
            <form action="{{ route('admin.servers.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Server Baru</label>
                    <input type="text" name="name" placeholder="S2 - Sunagakure" required class="input-ninja text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Host (Otomatis)</label>
                    <input type="text" name="host" value="{{ $defaultHost }}" required class="input-ninja text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Port WS &amp; Kondisi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="port" value="{{ $defaultPort }}" required class="input-ninja text-xs font-mono">
                        <select name="state_tag" class="input-ninja text-xs">
                            @foreach($stateTags as $val => $meta)
                                <option value="{{ $val }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <input type="hidden" name="is_new" value="1">
                    <input type="hidden" name="is_recommend" value="1">
                    <button type="submit" class="w-full btn-ninja-gold text-xs py-2.5">
                        <i class="fa-solid fa-plus"></i> Tambah Server
                    </button>
                </div>
            </form>
        </div>
    </details>

</div>
@endsection
