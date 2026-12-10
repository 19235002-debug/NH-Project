<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Ninja Heroes - Portal Pemain')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">
    @php
        /** @var \App\Models\User $player */
        $player = Auth::user();
        $primaryNav = [
            ['route' => 'player.dashboard', 'pattern' => 'player.dashboard', 'label' => 'Beranda', 'icon' => 'fa-house'],
            ['route' => 'player.gacha', 'pattern' => 'player.gacha*', 'label' => 'Gacha', 'icon' => 'fa-torii-gate'],
            ['route' => 'player.shop', 'pattern' => 'player.shop*', 'label' => 'Toko', 'icon' => 'fa-store'],
            ['route' => 'player.team', 'pattern' => 'player.team*', 'label' => 'Tim Ninja', 'icon' => 'fa-users'],
            ['route' => 'player.combine', 'pattern' => 'player.combine*', 'label' => 'Combine', 'icon' => 'fa-wand-magic-sparkles'],
            ['route' => 'player.arena', 'pattern' => 'player.arena*', 'label' => 'Menara Ujian', 'icon' => 'fa-khanda'],
            ['route' => 'player.pvp', 'pattern' => 'player.pvp*', 'label' => 'PvP Arena', 'icon' => 'fa-shield-halved'],
            ['route' => 'player.leaderboard', 'pattern' => 'player.leaderboard*', 'label' => 'Peringkat', 'icon' => 'fa-trophy'],
            ['route' => 'player.codex', 'pattern' => 'player.codex*', 'label' => 'Ensiklopedia', 'icon' => 'fa-book-open'],
            ['route' => 'player.apk', 'pattern' => 'player.apk*', 'label' => 'Download APK', 'icon' => 'fa-download'],
        ];
    @endphp

    <!-- Top Simple Header -->
    <header class="sticky top-0 z-40 bg-ninja-surface/90 backdrop-blur-xl border-b border-white/[0.08] shadow-lg shadow-black/25">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14 gap-3">

                <!-- Brand -->
                <a href="{{ route('player.dashboard') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-base font-black">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <span class="font-title font-bold text-base text-white group-hover:text-ninja-orange transition-colors">
                        NINJA HEROES
                    </span>
                </a>

                <!-- Resource Bar (Ringkas & Jelas) -->
                <div class="hidden md:flex items-center gap-2">
                    <div class="flex items-center bg-white/[0.04] border border-white/10 rounded-xl pl-2.5 pr-1 py-1 text-xs gap-2">
                        <i class="fa-solid fa-bolt text-amber-400"></i>
                        <span class="font-mono font-semibold text-white">{{ $player->stamina ?? 100 }}</span>
                        <form action="{{ route('player.ramen') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2 py-0.5 rounded-lg bg-ninja-orange/20 text-orange-300 hover:bg-ninja-orange hover:text-white transition-all text-[11px] font-bold" title="Tambah +50 Stamina Gratis">
                                +Ramen
                            </button>
                        </form>
                    </div>

                    <div class="flex items-center bg-white/[0.04] border border-white/10 rounded-xl px-2.5 py-1 text-xs gap-1.5" title="Silver">
                        <i class="fa-solid fa-coins text-slate-300"></i>
                        <span class="font-mono font-semibold text-slate-100">{{ number_format($player->silver ?? 0) }}</span>
                    </div>

                    <div class="flex items-center bg-amber-500/10 border border-amber-500/30 rounded-xl px-2.5 py-1 text-xs gap-1.5" title="Gold">
                        <i class="fa-solid fa-gem text-amber-400"></i>
                        <span class="font-mono font-bold text-amber-300">{{ number_format($player->gold ?? 0) }}</span>
                    </div>
                </div>

                <!-- Right User Actions -->
                <div class="flex items-center gap-2">
                    @if($player->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500/15 text-amber-300 border border-amber-500/35 hover:bg-amber-400 hover:text-slate-950 font-bold text-xs transition-all">
                            <i class="fa-solid fa-crown"></i>
                            <span class="hidden sm:inline">GM Panel</span>
                        </a>
                    @endif

                    <a href="{{ route('player.profile') }}" class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-xs transition-colors" title="Pengaturan Profil & Password">
                        <i class="fa-solid fa-circle-user text-cyan-300"></i>
                        <span class="font-bold text-white truncate max-w-[100px]">{{ $player->username }}</span>
                        <span class="hidden sm:inline text-[10px] font-mono text-slate-400">Lv.{{ $player->level }}</span>
                    </a>

                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="w-8 h-8 rounded-xl bg-white/[0.04] hover:bg-rose-500/20 hover:text-rose-300 border border-white/10 flex items-center justify-center text-xs text-slate-400 transition-all" title="Keluar">
                            <i class="fa-solid fa-power-off"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Mobile Resource Bar -->
            <div class="flex md:hidden items-center justify-between gap-2 py-1.5 border-t border-white/[0.06] text-[11px] font-mono">
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-lg bg-white/[0.04] text-slate-200"><i class="fa-solid fa-bolt text-amber-400"></i> {{ $player->stamina ?? 100 }}</span>
                    <form action="{{ route('player.ramen') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-2 py-0.5 rounded-lg bg-ninja-orange/20 text-orange-300 font-sans font-bold text-[10px]">+Ramen</button>
                    </form>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-lg bg-white/[0.04] text-slate-200"><i class="fa-solid fa-coins text-slate-400"></i> {{ number_format($player->silver ?? 0) }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-300 font-bold"><i class="fa-solid fa-gem text-amber-400"></i> {{ number_format($player->gold ?? 0) }}</span>
                </div>
            </div>
        </div>

        <!-- Primary Navigation Bar (8 Menu Inti Saja — Bersih & Tidak Penuh) -->
        <nav class="bg-slate-950/55 border-t border-white/[0.06]" aria-label="Menu Utama">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-1.5 py-2 overflow-x-auto no-scrollbar">
                @foreach($primaryNav as $item)
                    @php $isActive = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="nav-pill {{ $isActive ? 'nav-pill-active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="fa-solid {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <!-- Banner Klaim Hadiah Gold Gratis -->
    @if(!request()->routeIs('player.dashboard') && isset($globalNotice) && $globalNotice && $globalNotice->reward_gold > 0 && empty($hasClaimedGlobalNotice))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <a href="{{ route('player.dashboard') }}" class="p-3 rounded-xl bg-amber-500/15 border border-amber-500/35 text-amber-300 text-xs flex items-center justify-between gap-3 hover:border-amber-400 transition-all">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="px-2 py-0.5 rounded-md bg-amber-400 text-slate-950 font-extrabold text-[10px]">BONUS</span>
                    <span class="font-bold text-white truncate">{{ $globalNotice->title }} (+{{ number_format($globalNotice->reward_gold) }} Gold)</span>
                </div>
                <span class="font-bold whitespace-nowrap">Klaim →</span>
            </a>
        </div>
    @endif

    <!-- Notifikasi Flash -->
    @if(session('success') || session('error') || session('info'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full space-y-2">
            @if(session('success'))
                <div role="status" class="alert-box p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-circle-check text-emerald-400"></i><span>{{ session('success') }}</span></div>
                    <button type="button" data-dismiss-alert class="text-emerald-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="alert-box p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-circle-exclamation text-rose-400"></i><span>{{ session('error') }}</span></div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
            @if(session('info'))
                <div role="status" class="alert-box p-3.5 rounded-xl bg-cyan-500/15 border border-cyan-500/35 text-cyan-200 text-xs sm:text-sm flex items-center justify-between gap-3 animate-fade-in">
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-circle-info text-cyan-400"></i><span>{{ session('info') }}</span></div>
                    <button type="button" data-dismiss-alert class="text-cyan-300/70 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer dengan Link Info Cepat (Berita, Status Server, FAQ) -->
    <footer class="bg-slate-950/70 border-t border-white/[0.06] py-4 text-xs text-slate-400 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3">
            <span class="text-slate-500"><strong class="text-slate-300">Ninja Heroes</strong> · Web &amp; Mobile APK Sinkron</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('info.news') }}" class="hover:text-white transition-colors">Berita</a>
                <a href="{{ route('info.status') }}" class="hover:text-white transition-colors">Status Server</a>
                <a href="{{ route('info.faq') }}" class="hover:text-white transition-colors">Bantuan &amp; FAQ</a>
                <a href="{{ route('player.profile') }}" class="hover:text-white transition-colors">Profil</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
