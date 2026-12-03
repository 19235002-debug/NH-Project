@extends('layouts.admin')

@section('title', 'Manajemen Server - GM Console')

@section('content')
@php
    $stateTags = [
        'smooth' => ['label' => 'Smooth', 'badge' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35'],
        'new' => ['label' => 'New', 'badge' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/35'],
        'hot' => ['label' => 'Hot', 'badge' => 'bg-orange-500/15 text-orange-300 border-orange-500/35'],
        'busy' => ['label' => 'Busy', 'badge' => 'bg-amber-500/15 text-amber-300 border-amber-500/35'],
        'maintenance' => ['label' => 'Maintenance', 'badge' => 'bg-rose-500/15 text-rose-300 border-rose-500/35'],
    ];
@endphp
<div class="space-y-6 animate-fade-in">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-title font-bold text-2xl text-white tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-server text-amber-400"></i>
                <span>Manajemen Server Game</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Kelola daftar dunia server (S1, S2, dst.), host/port WebSocket, dan status ketersediaan yang tampil di layar pilih server APK.
            </p>
        </div>

        <span class="px-3.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono font-bold text-slate-300 self-start sm:self-auto">
            Total Terdaftar: <strong class="text-amber-300">{{ $servers->count() }}</strong> Server
        </span>
    </div>

    <!-- Add Server Card -->
    <div class="glass-panel p-5 sm:p-6 border-amber-500/25">
        <div class="mb-4">
            <h2 class="font-title font-bold text-base text-amber-300 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Tambah Server Baru
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">
                Satu akun pemain dapat membuat karakter berbeda di setiap server (maksimal 1 karakter per akun di setiap server).
            </p>
        </div>

        <form action="{{ route('admin.servers.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Server</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: S2 - Sunagakure" required class="input-ninja text-xs">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Host / Domain</label>
                <input type="text" name="host" value="{{ old('host', 'nh.digislams.my.id') }}" required class="input-ninja text-xs font-mono">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Port WS</label>
                <input type="number" name="port" value="{{ old('port', 80) }}" required class="input-ninja text-xs font-mono">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Tag Status</label>
                <select name="state_tag" class="input-ninja text-xs">
                    @foreach($stateTags as $val => $meta)
                        <option value="{{ $val }}" @selected(old('state_tag', 'smooth') === $val)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 lg:col-span-12 flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-white/[0.06]">
                <div class="flex flex-wrap items-center gap-5 text-xs text-slate-300">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="is_new" value="1" checked>
                        <span>Label Server Baru (NEW)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="is_recommend" value="1" checked>
                        <span>Rekomendasikan Server (REC)</span>
                    </label>
                </div>

                <button type="submit" class="btn-ninja-gold text-xs py-2.5 px-5">
                    <i class="fa-solid fa-plus"></i> Tambah Server
                </button>
            </div>
        </form>
    </div>

    <!-- Servers Table -->
    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.03] text-slate-400 text-[11px] uppercase tracking-wider font-mono">
                        <th class="py-3.5 px-4">SID</th>
                        <th class="py-3.5 px-4">Nama Server</th>
                        <th class="py-3.5 px-4">Endpoint WebSocket</th>
                        <th class="py-3.5 px-4">Populasi</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Label</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($servers as $srv)
                        @php $tagMeta = $stateTags[$srv->state_tag] ?? $stateTags['smooth']; @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-amber-300">S{{ $srv->id }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white flex items-center gap-2">
                                    <span>{{ $srv->name }}</span>
                                    @if($srv->is_new)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">NEW</span>
                                    @endif
                                    @if($srv->is_recommend)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30">REC</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-300">{{ $srv->host }}:{{ $srv->port }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-200">{{ number_format($srv->player_count) }} Karakter</td>
                            <td class="py-3.5 px-4">
                                @if($srv->status)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-300 border border-emerald-500/35">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> ONLINE
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500/15 text-rose-300 border border-rose-500/35">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span> MAINTENANCE
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $tagMeta['badge'] }}">
                                    {{ $tagMeta['label'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <form action="{{ route('admin.servers.toggle', $srv->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-ninja-secondary text-xs py-1.5 px-3">
                                            <i class="fa-solid fa-power-off text-[10px]"></i>
                                            <span>{{ $srv->status ? 'Maintenance' : 'Aktifkan' }}</span>
                                        </button>
                                    </form>
                                    @if($srv->id != 1)
                                        <form action="{{ route('admin.servers.destroy', $srv->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus server {{ $srv->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ninja-danger py-1.5 px-3">
                                                <i class="fa-solid fa-trash-can"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-500">Belum ada server terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
