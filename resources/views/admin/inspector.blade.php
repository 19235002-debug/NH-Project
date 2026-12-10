@extends('layouts.admin')

@section('title', 'Log Koneksi APK - GM Panel')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Log Koneksi APK ({{ number_format($totalPackets) }})</h1>
            <p class="text-xs text-slate-400">Catatan aktivitas login &amp; server dari aplikasi Android/Emulator.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.inspector.prune') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="btn-ninja-secondary py-2 px-3 text-xs">
                    <i class="fa-solid fa-broom text-amber-300"></i> Hapus Log &gt; {{ $retentionDays > 0 ? $retentionDays : 7 }} Hari
                </button>
            </form>
            <form action="{{ route('admin.inspector.clear') }}" method="POST" onsubmit="return confirm('Kosongkan seluruh catatan log?')" class="inline">
                @csrf
                <button type="submit" class="btn-ninja-danger py-2 px-3 text-xs">
                    <i class="fa-solid fa-trash-can"></i> Hapus Semua
                </button>
            </form>
        </div>
    </div>

    <!-- Pengaturan Auto-Cleanup Log -->
    <div class="glass-panel p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-cyan-500/25">
        <div class="text-xs">
            <div class="font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-cyan-300"></i> Pembersihan Otomatis Log
            </div>
            <div class="text-slate-400 mt-0.5">
                Log lama otomatis dihapus di latar belakang agar database tidak penuh saat di-backup.
                @if(!empty($prunedCount) && $prunedCount > 0)
                    <span class="text-emerald-300 font-semibold ml-1">({{ $prunedCount }} log lama baru saja dibersihkan)</span>
                @endif
            </div>
        </div>

        <form action="{{ route('admin.inspector.retention') }}" method="POST" class="flex items-center gap-2 shrink-0">
            @csrf
            <select name="days" class="input-ninja text-xs py-1.5 px-3 w-44">
                @foreach([1 => 'Simpan 1 Hari', 3 => 'Simpan 3 Hari', 7 => 'Simpan 7 Hari (Saran)', 14 => 'Simpan 14 Hari', 30 => 'Simpan 30 Hari', 0 => 'Matikan Auto-Hapus'] as $dVal => $dLabel)
                    <option value="{{ $dVal }}" {{ (int) $retentionDays === $dVal ? 'selected' : '' }}>{{ $dLabel }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-ninja-cyan py-1.5 px-3.5 text-xs">Simpan</button>
        </form>
    </div>

    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse font-mono">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.03] text-slate-400 text-[11px] uppercase font-sans">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Request</th>
                        <th class="py-3 px-4">IP Perangkat</th>
                        <th class="py-3 px-4">Isi Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($packets as $p)
                        <tr class="hover:bg-white/[0.02] align-top">
                            <td class="py-3 px-4 text-slate-400 whitespace-nowrap">{{ date('d M H:i:s', strtotime($p->created_at)) }}</td>
                            <td class="py-3 px-4">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $p->method === 'POST' ? 'bg-amber-500/20 text-amber-300' : 'bg-sky-500/20 text-sky-300' }}">{{ $p->method }}</span>
                                <span class="text-white font-bold ml-1">/{{ $p->endpoint }}</span>
                            </td>
                            <td class="py-3 px-4 text-slate-400 whitespace-nowrap">{{ $p->ip }}</td>
                            <td class="py-3 px-4 max-w-md font-sans">
                                @if(!empty($p->body))
                                    <details>
                                        <summary class="cursor-pointer text-xs text-cyan-300 hover:underline">Lihat isi ({{ strlen($p->body) }} B)</summary>
                                        <pre class="mt-2 p-2.5 rounded-xl bg-slate-950/90 border border-white/10 text-[11px] font-mono text-slate-300 whitespace-pre-wrap break-all max-h-40 overflow-y-auto">{{ $p->body }}</pre>
                                    </details>
                                @else
                                    <span class="text-slate-600 text-[11px]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-10 text-slate-500 font-sans">Belum ada log koneksi dari APK.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($packets->hasPages())
            <div class="p-4 border-t border-white/10 font-sans">{{ $packets->links() }}</div>
        @endif
    </div>

</div>
@endsection
