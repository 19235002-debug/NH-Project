@extends('layouts.admin')

@section('title', 'Game Master Dashboard - Ninja Heroes')

@section('content')
<div class="space-y-6 animate-fade-in">

    <!-- Core Server Live Banner -->
    <div class="glass-panel p-5 sm:p-6 border-l-4 {{ $socketRunning ? 'border-l-emerald-400' : 'border-l-amber-400' }} flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full {{ $socketRunning ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }}"></span>
                <h1 class="font-title font-bold text-lg sm:text-xl text-white">Status Core Engine Server</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold font-mono {{ $socketRunning ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/35' : 'bg-amber-500/15 text-amber-300 border border-amber-500/35' }}">
                    {{ $socketRunning ? 'WEBSOCKET ONLINE' : 'STANDBY / REVERSE PROXY' }}
                </span>
            </div>
            <p class="text-xs text-slate-400">
                Daemon Python <code class="text-amber-300 font-mono">game_server.py</code> · HTTP Game Adapter <code class="text-cyan-300 font-mono">Laravel Active</code>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.servers') }}" class="btn-ninja-secondary text-xs py-2">
                <i class="fa-solid fa-server text-amber-400"></i> Daftar Server
            </a>
            <a href="{{ route('admin.inspector') }}" class="btn-ninja-secondary text-xs py-2">
                <i class="fa-solid fa-network-wired text-ninja-cyan"></i> Packet Inspector
            </a>
            <a href="{{ route('admin.players') }}" class="btn-ninja-gold text-xs py-2">
                <i class="fa-solid fa-users-gear"></i> Kelola Pemain
            </a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Total Pemain</span>
                <i class="fa-solid fa-users text-blue-400"></i>
            </div>
            <div class="text-2xl font-bold text-white font-mono">{{ number_format($stats['total_users']) }}</div>
            <div class="text-[10px] text-emerald-400">Akun Terdaftar</div>
        </div>

        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Akun Diblokir</span>
                <i class="fa-solid fa-user-slash text-rose-400"></i>
            </div>
            <div class="text-2xl font-bold {{ $stats['total_banned'] > 0 ? 'text-rose-400' : 'text-slate-300' }} font-mono">
                {{ number_format($stats['total_banned']) }}
            </div>
            <div class="text-[10px] text-slate-500">Status Banned</div>
        </div>

        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Sirkulasi Silver</span>
                <i class="fa-solid fa-coins text-slate-300"></i>
            </div>
            <div class="text-xl font-bold text-slate-100 font-mono truncate" title="{{ number_format($stats['total_silver']) }}">
                {{ number_format($stats['total_silver'] / 1000000, 1) }}M
            </div>
            <div class="text-[10px] text-slate-500">Total Silver</div>
        </div>

        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Sirkulasi Gold</span>
                <i class="fa-solid fa-gem text-amber-400"></i>
            </div>
            <div class="text-xl font-bold text-amber-300 font-mono truncate" title="{{ number_format($stats['total_gold']) }}">
                {{ number_format($stats['total_gold']) }}
            </div>
            <div class="text-[10px] text-amber-400/80">Total Gold</div>
        </div>

        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Shinobi Dimiliki</span>
                <i class="fa-solid fa-user-ninja text-ninja-orange"></i>
            </div>
            <div class="text-2xl font-bold text-orange-300 font-mono">{{ number_format($stats['total_ninjas_owned']) }}</div>
            <div class="text-[10px] text-slate-500">Unit Inventory</div>
        </div>

        <div class="glass-panel p-4 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Log Paket APK</span>
                <i class="fa-solid fa-wave-square text-ninja-cyan"></i>
            </div>
            <div class="text-2xl font-bold text-cyan-300 font-mono">{{ number_format($stats['total_packet_logs']) }}</div>
            <div class="text-[10px] text-cyan-400/80">HTTP Adapter</div>
        </div>
    </div>

    <!-- Activity Split Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Registered Players -->
        <section class="glass-panel p-5 sm:p-6">
            <div class="flex items-center justify-between pb-3.5 border-b border-white/[0.08] mb-4">
                <h2 class="font-title font-bold text-sm sm:text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-amber-400"></i> Pemain Terdaftar Terbaru
                </h2>
                <a href="{{ route('admin.players') }}" class="text-xs font-bold text-amber-300 hover:text-amber-200">Lihat Semua →</a>
            </div>

            <div class="space-y-2.5">
                @forelse($recentUsers as $u)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-950/60 border border-white/[0.06] text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-300 flex items-center justify-center font-bold font-mono uppercase flex-shrink-0">
                                {{ substr($u->username, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-white flex items-center gap-1.5 truncate">
                                    <span>{{ $u->username }}</span>
                                    @if($u->isAdmin())
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30">GM</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono">Lv. {{ $u->level }} · VIP {{ $u->vip_level }}</div>
                            </div>
                        </div>
                        <div class="text-right font-mono text-[11px] flex-shrink-0 pl-2">
                            <div class="text-amber-300 font-bold">{{ number_format($u->gold) }} G</div>
                            <div class="text-slate-400">{{ number_format($u->silver) }} S</div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-500 text-xs">Belum ada pemain terdaftar.</div>
                @endforelse
            </div>
        </section>

        <!-- Recent Mobile APK Traffic -->
        <section class="glass-panel p-5 sm:p-6">
            <div class="flex items-center justify-between pb-3.5 border-b border-white/[0.08] mb-4">
                <h2 class="font-title font-bold text-sm sm:text-base text-white flex items-center gap-2">
                    <i class="fa-solid fa-network-wired text-ninja-cyan"></i> Traffic Klien Mobile APK Terbaru
                </h2>
                <a href="{{ route('admin.inspector') }}" class="text-xs font-bold text-cyan-300 hover:text-cyan-200">Buka Inspector →</a>
            </div>

            <div class="space-y-2">
                @forelse($recentPackets as $p)
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-white/[0.06] flex items-center justify-between gap-2 text-xs font-mono">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold {{ $p->method === 'POST' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-sky-500/20 text-sky-300 border border-sky-500/30' }}">
                                {{ $p->method }}
                            </span>
                            <span class="text-slate-200 truncate">/{{ $p->endpoint }}</span>
                        </div>
                        <span class="text-[11px] text-slate-500 whitespace-nowrap">
                            {{ date('H:i:s', strtotime($p->created_at)) }}
                        </span>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-500 text-xs">Belum ada request klien APK terekam.</div>
                @endforelse
            </div>
        </section>
    </div>

    <!-- Live game_server.log Tail -->
    <section class="glass-panel p-5 sm:p-6">
        <div class="flex items-center justify-between pb-3.5 border-b border-white/[0.08] mb-3.5">
            <h2 class="font-title font-bold text-sm sm:text-base text-white flex items-center gap-2">
                <i class="fa-solid fa-terminal text-emerald-400"></i> Log Terbaru WebSocket (game_server.log)
            </h2>
            <span class="text-[11px] font-mono text-slate-400">40 baris terakhir</span>
        </div>

        @if(!empty($serverLogLines))
            <pre class="p-3.5 rounded-xl bg-slate-950/90 border border-white/10 font-mono text-[11px] text-emerald-300/90 max-h-60 overflow-y-auto whitespace-pre-wrap break-words leading-relaxed">{{ implode("\n", $serverLogLines) }}</pre>
        @else
            <div class="text-center py-6 text-slate-500 text-xs">File <code class="font-mono">game_server.log</code> belum tersedia atau kosong.</div>
        @endif
    </section>

</div>
@endsection
