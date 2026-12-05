<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Ninja Heroes - Game Master Console')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Vite Compiled Tailwind CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">
    @php
        /** @var \App\Models\User $gmUser */
        $gmUser = Auth::user();
        $gmNav = [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Ringkasan', 'icon' => 'fa-gauge-high'],
            ['route' => 'admin.players', 'pattern' => 'admin.players*', 'label' => 'Pemain', 'icon' => 'fa-users-gear'],
            ['route' => 'admin.servers', 'pattern' => 'admin.servers*', 'label' => 'Server Game', 'icon' => 'fa-server'],
            ['route' => 'admin.gacha-rates', 'pattern' => 'admin.gacha-rates*', 'label' => 'Rate Gacha', 'icon' => 'fa-percent'],
            ['route' => 'admin.redeem-codes', 'pattern' => 'admin.redeem-codes*', 'label' => 'Kode Redeem', 'icon' => 'fa-ticket'],
            ['route' => 'admin.notices', 'pattern' => 'admin.notices*', 'label' => 'Pengumuman & Airdrop', 'icon' => 'fa-bullhorn'],
            ['route' => 'admin.inspector', 'pattern' => 'admin.inspector*', 'label' => 'Packet Inspector', 'icon' => 'fa-network-wired'],
        ];
    @endphp

    <!-- Top Admin Command Header -->
    <header class="sticky top-0 z-40 bg-ninja-surface/90 backdrop-blur-xl border-b border-amber-500/20 shadow-lg shadow-black/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">

                <!-- GM Brand -->
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-400 via-amber-500 to-orange-500 flex items-center justify-center text-slate-950 text-lg font-black shadow-glow-gold group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div>
                        <div class="font-title font-bold text-base sm:text-lg tracking-tight text-white flex items-center gap-2 leading-none">
                            <span>GM COMMAND CENTER</span>
                            <span class="hidden sm:inline-block text-[10px] px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40 font-mono">ADMIN</span>
                        </div>
                        <div class="text-[10px] uppercase font-bold tracking-widest text-amber-400/90 mt-0.5">
                            Ninja Heroes Private Server
                        </div>
                    </div>
                </a>

                <!-- Actions -->
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('player.dashboard') }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-ninja-cyan/15 text-cyan-300 border border-ninja-cyan/35 hover:bg-ninja-cyan hover:text-slate-950 font-bold text-xs transition-all">
                        <i class="fa-solid fa-gamepad"></i>
                        <span class="hidden sm:inline">Portal Player</span>
                    </a>

                    <div class="flex items-center gap-2 pl-2.5 border-l border-white/10">
                        <div class="text-right hidden sm:block leading-tight">
                            <div class="text-xs font-bold text-white">{{ $gmUser->username }}</div>
                            <div class="text-[10px] font-mono font-bold text-amber-400">GAME MASTER</div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="w-9 h-9 rounded-xl bg-white/[0.04] hover:bg-rose-500/20 hover:text-rose-300 hover:border-rose-500/40 border border-white/10 flex items-center justify-center text-xs text-slate-400 transition-all" title="Keluar">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- GM Navigation Tabs -->
        <nav class="bg-slate-950/60 border-t border-white/[0.06]" aria-label="Menu Game Master">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-1.5 py-2 overflow-x-auto no-scrollbar">
                @foreach($gmNav as $item)
                    @php $isActive = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="nav-pill {{ $isActive ? 'nav-pill-gm-active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="fa-solid {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <!-- Flash Alerts -->
    @if(session('success') || session('error') || $errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full space-y-2.5">
            @if(session('success'))
                <div role="status" class="alert-box p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md animate-fade-in">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-emerald-300/70 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="alert-box p-4 rounded-2xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md animate-fade-in">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-exclamation text-rose-400 text-base"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
            @if($errors->any())
                <div role="alert" class="alert-box p-4 rounded-2xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md animate-fade-in">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400 text-base"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
        </div>
    @endif

    <!-- GM Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @yield('content')
    </main>

    <!-- GM Footer -->
    <footer class="bg-slate-950/70 border-t border-amber-500/10 py-5 text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                <span class="text-amber-400 font-bold">Ninja Heroes GM Console</span> · Manajemen Server &amp; Database
            </div>
            <div class="text-[11px] text-slate-500 font-mono">
                DB: {{ config('database.connections.mysql.database') }} · WebSocket Engine: game_server.py
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
