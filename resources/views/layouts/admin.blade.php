<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GM Panel - Ninja Heroes')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">
    @php
        /** @var \App\Models\User $gmUser */
        $gmUser = Auth::user();
        $gmNav = [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Beranda', 'icon' => 'fa-gauge-high'],
            ['route' => 'admin.players', 'pattern' => 'admin.players*', 'label' => 'Pemain', 'icon' => 'fa-users'],
            ['route' => 'admin.endpoints', 'pattern' => 'admin.endpoints*', 'label' => 'Hosting & Offline', 'icon' => 'fa-globe'],
            ['route' => 'admin.backup', 'pattern' => 'admin.backup*', 'label' => 'Backup DB', 'icon' => 'fa-database'],
            ['route' => 'admin.servers', 'pattern' => 'admin.servers*', 'label' => 'Server', 'icon' => 'fa-server'],
            ['route' => 'admin.gacha-rates', 'pattern' => 'admin.gacha-rates*', 'label' => 'Rate Gacha', 'icon' => 'fa-percent'],
            ['route' => 'admin.redeem-codes', 'pattern' => 'admin.redeem-codes*', 'label' => 'Kode Redeem', 'icon' => 'fa-ticket'],
            ['route' => 'admin.notices', 'pattern' => 'admin.notices*', 'label' => 'Pengumuman', 'icon' => 'fa-bullhorn'],
            ['route' => 'admin.inspector', 'pattern' => 'admin.inspector*', 'label' => 'Log Paket', 'icon' => 'fa-terminal'],
        ];
    @endphp

    <!-- Top GM Header -->
    <header class="sticky top-0 z-40 bg-ninja-surface/90 backdrop-blur-xl border-b border-amber-500/20 shadow-lg shadow-black/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14 gap-3">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-400 to-orange-500 flex items-center justify-center text-slate-950 text-base font-black">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div class="font-title font-bold text-base text-white flex items-center gap-2">
                        <span>GM PANEL</span>
                        <span class="hidden sm:inline-block text-[10px] px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/35">Ninja Heroes</span>
                    </div>
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ route('player.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 hover:bg-cyan-400 hover:text-slate-950 font-bold text-xs transition-all">
                        <i class="fa-solid fa-gamepad"></i>
                        <span>Mode Player</span>
                    </a>

                    <span class="hidden sm:inline text-xs font-semibold text-slate-300 pl-2 border-l border-white/10">{{ $gmUser->username }}</span>

                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="w-8 h-8 rounded-xl bg-white/[0.05] hover:bg-rose-500/20 hover:text-rose-300 border border-white/10 flex items-center justify-center text-xs text-slate-400 transition-all" title="Keluar">
                            <i class="fa-solid fa-power-off"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- GM Menu Bar -->
        <nav class="bg-slate-950/60 border-t border-white/[0.06]" aria-label="Menu GM">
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

    <!-- Notifikasi Flash -->
    @if(session('success') || session('error') || $errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full space-y-2">
            @if(session('success'))
                <div role="status" class="alert-box p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-400"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-emerald-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="alert-box p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
            @if($errors->any())
                <div role="alert" class="alert-box p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <footer class="bg-slate-950/70 border-t border-white/[0.06] py-4 text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-2">
            <span><strong class="text-amber-400">GM Panel</strong> · Ninja Heroes</span>
            <span class="font-mono text-[11px]">DB: {{ config('database.connections.mysql.database') }}</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
