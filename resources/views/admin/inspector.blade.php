@extends('layouts.admin')

@section('title', 'Packet Inspector (APK) - GM Console')

@section('content')
<div class="space-y-6 animate-fade-in">

    <!-- Header & Clear Button -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-title font-bold text-2xl text-white tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-network-wired text-ninja-cyan"></i>
                <span>Packet Inspector (Mobile APK)</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Pantau seluruh request HTTP &amp; payload JSON yang dikirimkan oleh runtime klien game secara real-time.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <span class="px-3.5 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono font-bold text-slate-300">
                Total Log: <span class="text-cyan-300">{{ number_format($totalPackets) }}</span>
            </span>
            <form action="{{ route('admin.inspector.clear') }}" method="POST" onsubmit="return confirm('Bersihkan seluruh riwayat packet log?')">
                @csrf
                <button type="submit" class="btn-ninja-danger py-2 px-3.5">
                    <i class="fa-solid fa-trash-can"></i> Bersihkan Log
                </button>
            </form>
        </div>
    </div>

    <!-- Packets Table -->
    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse font-mono">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.03] text-slate-400 text-[11px] uppercase tracking-wider font-sans">
                        <th class="py-3.5 px-4">ID</th>
                        <th class="py-3.5 px-4">Metode</th>
                        <th class="py-3.5 px-4">Endpoint</th>
                        <th class="py-3.5 px-4">IP Klien</th>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Payload Body</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($packets as $p)
                        <tr class="hover:bg-white/[0.02] transition-colors align-top">
                            <td class="py-3.5 px-4 text-slate-500">#{{ $p->id }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold {{ $p->method === 'POST' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-sky-500/20 text-sky-300 border border-sky-500/30' }}">
                                    {{ $p->method }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-white text-[11px]">
                                /{{ $p->endpoint }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 text-[11px] whitespace-nowrap">
                                {{ $p->ip }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 text-[11px] whitespace-nowrap">
                                {{ date('Y-m-d H:i:s', strtotime($p->created_at)) }}
                            </td>
                            <td class="py-3.5 px-4 max-w-md font-sans">
                                @if($p->body !== null && $p->body !== '')
                                    <details class="group">
                                        <summary class="cursor-pointer text-xs font-semibold text-cyan-300 hover:text-cyan-200 select-none inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-code text-[10px]"></i>
                                            <span>Lihat Payload ({{ strlen($p->body) }} B)</span>
                                        </summary>
                                        <pre class="mt-2 p-3 rounded-xl bg-slate-950/90 border border-white/10 text-[11px] font-mono text-slate-300 whitespace-pre-wrap break-all max-h-48 overflow-y-auto">{{ $p->body }}</pre>
                                    </details>
                                @else
                                    <span class="text-slate-600 text-[11px] italic">Kosong</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-500 font-sans text-xs">
                                Belum ada request paket yang terekam dari klien game APK.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($packets->hasPages())
            <div class="p-4 border-t border-white/10 font-sans">
                {{ $packets->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
