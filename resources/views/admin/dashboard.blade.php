@extends('layouts.admin')

@section('title', 'Beranda GM - Ninja Heroes')

@section('content')
<div class="space-y-6 animate-fade-in">

    <!-- Status Server & Menu Cepat GM -->
    <div class="glass-panel p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-l-4 {{ $socketRunning ? 'border-l-emerald-400' : 'border-l-rose-400' }}">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Selamat Datang, Game Master</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $socketRunning ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $socketRunning ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                    {{ $socketRunning ? 'Server Game Online (:' . ($wsPort ?? 8080) . ')' : 'Server Game Mati' }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">Pilih menu cepat di bawah atau kontrol mesin game langsung dari sini.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if(!$socketRunning)
                <form action="{{ route('admin.game-server.control') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="start">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition-all inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-play"></i> Nyalakan Server
                    </button>
                </form>
            @else
                <form action="{{ route('admin.game-server.control') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="restart">
                    <button type="submit" class="btn-ninja-secondary text-xs py-2 px-3">
                        <i class="fa-solid fa-rotate text-cyan-300"></i> Restart Server
                    </button>
                </form>
            @endif

            <a href="{{ route('admin.backup') }}" class="btn-ninja-secondary text-xs py-2 px-3">
                <i class="fa-solid fa-database text-emerald-300"></i> Backup DB
            </a>

            <a href="{{ route('admin.endpoints') }}" class="btn-ninja-gold text-xs py-2 px-3.5">
                <i class="fa-solid fa-globe"></i> Hosting / Offline
            </a>
        </div>
    </div>

    <!-- Mode Maintenance Cepat (Sinkron Web & APK) -->
    @php $mOn = !empty($maintenance['enabled']); @endphp
    <div class="glass-panel p-5 border {{ $mOn ? 'border-amber-400 bg-amber-500/10' : 'border-white/10' }}">
        <form action="{{ route('admin.maintenance.toggle') }}" method="POST" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            @csrf
            <input type="hidden" name="enabled" value="{{ $mOn ? '0' : '1' }}">

            <div class="flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base {{ $mOn ? 'bg-amber-400 text-slate-950' : 'bg-white/[0.06] text-slate-300' }}">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
                <div>
                    <div class="font-bold text-sm text-white flex items-center gap-2">
                        <span>Mode Maintenance</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $mOn ? 'bg-amber-400 text-slate-950' : 'bg-white/10 text-slate-400' }}">
                            {{ $mOn ? 'AKTIF' : 'MATI' }}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-400">Tampilkan pesan perbaikan di Web &amp; blokir login APK pemain (GM tetap bisa masuk).</div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1 lg:max-w-xl">
                <input type="text" name="message" value="{{ $maintenance['message'] ?? '' }}" placeholder="Pesan untuk pemain saat maintenance..." class="input-ninja text-xs py-2 flex-1">
                <button type="submit" class="shrink-0 py-2 px-4 rounded-xl text-xs font-bold transition-all {{ $mOn ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950' : 'bg-amber-500 hover:bg-amber-400 text-slate-950' }}">
                    <i class="fa-solid {{ $mOn ? 'fa-play' : 'fa-power-off' }} mr-1"></i>
                    {{ $mOn ? 'Matikan Maintenance' : 'Aktifkan Maintenance' }}
                </button>
            </div>
        </form>
    </div>

    <!-- 4 Menu Pintasan Utama GM (1-Klik) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.players') }}" class="glass-panel p-4 hover:border-amber-400/50 transition-all group flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-500/15 text-amber-300 flex items-center justify-center text-lg group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <div class="font-bold text-sm text-white group-hover:text-amber-300">Kelola Pemain</div>
                <div class="text-[11px] text-slate-400">Edit Gold, VIP &amp; Kirim Ninja</div>
            </div>
        </a>

        <a href="{{ route('admin.notices') }}" class="glass-panel p-4 hover:border-emerald-400/50 transition-all group flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-500/15 text-emerald-300 flex items-center justify-center text-lg group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
            <div>
                <div class="font-bold text-sm text-white group-hover:text-emerald-300">Bagi Gold &amp; Info</div>
                <div class="text-[11px] text-slate-400">Kirim pengumuman &amp; airdrop</div>
            </div>
        </a>

        <a href="{{ route('admin.redeem-codes') }}" class="glass-panel p-4 hover:border-cyan-400/50 transition-all group flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-cyan-500/15 text-cyan-300 flex items-center justify-center text-lg group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div>
                <div class="font-bold text-sm text-white group-hover:text-cyan-300">Kode Redeem</div>
                <div class="text-[11px] text-slate-400">Buat voucher hadiah gratis</div>
            </div>
        </a>

        <a href="{{ route('admin.gacha-rates') }}" class="glass-panel p-4 hover:border-orange-400/50 transition-all group flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-orange-500/15 text-orange-300 flex items-center justify-center text-lg group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-percent"></i>
            </div>
            <div>
                <div class="font-bold text-sm text-white group-hover:text-orange-300">Rate Gacha</div>
                <div class="text-[11px] text-slate-400">Atur peluang dapat Ninja UR</div>
            </div>
        </a>
    </div>

    <!-- 4 Angka Ringkasan Penting -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Total Pemain</div>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ number_format($stats['total_users']) }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Total Ninja Dimiliki</div>
            <div class="text-2xl font-bold text-orange-300 font-mono mt-1">{{ number_format($stats['total_ninjas_owned']) }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Total Gold Beredar</div>
            <div class="text-2xl font-bold text-amber-300 font-mono mt-1">{{ number_format($stats['total_gold']) }}</div>
        </div>
        <div class="glass-panel p-4">
            <div class="text-xs text-slate-400">Akun Diblokir (Ban)</div>
            <div class="text-2xl font-bold {{ $stats['total_banned'] > 0 ? 'text-rose-400' : 'text-slate-300' }} font-mono mt-1">{{ number_format($stats['total_banned']) }}</div>
        </div>
    </div>

    <!-- Daftar Pemain Terbaru -->
    <section class="glass-panel p-5">
        <div class="flex items-center justify-between pb-3 border-b border-white/[0.08] mb-3">
            <h2 class="font-title font-bold text-base text-white">Pemain Baru Mendaftar</h2>
            <a href="{{ route('admin.players') }}" class="text-xs font-bold text-amber-300 hover:text-amber-200">Kelola Semua →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($recentUsers as $u)
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-950/60 border border-white/[0.06] text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-white truncate">
                            {{ $u->username }}
                            @if($u->isAdmin())
                                <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500/20 text-amber-300">GM</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400">Lv.{{ $u->level }} · VIP {{ $u->vip_level }}</div>
                    </div>
                    <div class="text-right font-mono text-[11px] shrink-0 pl-2">
                        <div class="text-amber-300 font-bold">{{ number_format($u->gold) }} G</div>
                        <div class="text-slate-400">{{ number_format($u->silver) }} S</div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-6 text-slate-500 text-xs">Belum ada pemain terdaftar.</div>
            @endforelse
        </div>
    </section>

    <!-- Log Teknis Server (Dilipat agar tampilan tetap bersih) -->
    <details class="glass-panel group">
        <summary class="p-4 sm:px-5 cursor-pointer list-none flex items-center justify-between text-xs font-bold text-slate-400 hover:text-white">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-terminal text-emerald-400"></i> Lihat Log Teknis Server &amp; Koneksi APK ({{ number_format($stats['total_packet_logs']) }} log)
            </span>
            <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="px-5 pb-5 pt-2 border-t border-white/10 grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                    <span class="font-bold text-slate-300">Request APK Terbaru</span>
                    <a href="{{ route('admin.inspector') }}" class="text-cyan-300 hover:underline">Buka Log Lengkap →</a>
                </div>
                <div class="space-y-1.5">
                    @forelse($recentPackets as $p)
                        <div class="p-2 rounded-lg bg-slate-950/70 border border-white/5 flex items-center justify-between text-[11px] font-mono">
                            <span class="text-slate-200 truncate"><strong class="text-amber-300">{{ $p->method }}</strong> /{{ $p->endpoint }}</span>
                            <span class="text-slate-500">{{ date('H:i:s', strtotime($p->created_at)) }}</span>
                        </div>
                    @empty
                        <div class="text-xs text-slate-500 py-3">Belum ada trafik APK.</div>
                    @endforelse
                </div>
            </div>
            <div>
                <div class="text-xs font-bold text-slate-300 mb-2">Log WebSocket (game_server.log)</div>
                @if(!empty($serverLogLines))
                    <pre class="p-3 rounded-xl bg-slate-950/90 border border-white/10 font-mono text-[11px] text-emerald-300/90 max-h-48 overflow-y-auto whitespace-pre-wrap break-words">{{ implode("\n", $serverLogLines) }}</pre>
                @else
                    <div class="text-xs text-slate-500 py-3">Log kosong / berjalan di terminal langsung.</div>
                @endif
            </div>
        </div>
    </details>

</div>
@endsection
