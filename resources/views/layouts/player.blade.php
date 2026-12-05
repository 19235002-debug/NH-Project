<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Ninja Heroes - Portal Shinobi')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Vite Compiled Tailwind CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">
    @php
        /** @var \App\Models\User $player */
        $player = Auth::user();
        $mainNinja = $player->mainNinja;
        $mn = $mainNinja?->master;
        $navItems = [
            ['route' => 'player.dashboard', 'pattern' => 'player.dashboard', 'label' => 'Dashboard', 'icon' => 'fa-house'],
            ['route' => 'player.gacha', 'pattern' => 'player.gacha*', 'label' => 'Ninja Hut & Crane', 'icon' => 'fa-torii-gate'],
            ['route' => 'player.team', 'pattern' => 'player.team*', 'label' => 'Shinobi Team', 'icon' => 'fa-users'],
            ['route' => 'player.combine', 'pattern' => 'player.combine*', 'label' => 'Combine', 'icon' => 'fa-wand-magic-sparkles'],
            ['route' => 'player.arena', 'pattern' => 'player.arena*', 'label' => 'Exam Tower', 'icon' => 'fa-khanda'],
            ['route' => 'player.leaderboard', 'pattern' => 'player.leaderboard*', 'label' => 'Peringkat', 'icon' => 'fa-trophy'],
            ['route' => 'player.codex', 'pattern' => 'player.codex*', 'label' => 'Codex', 'icon' => 'fa-book-journal-whills'],
            ['route' => 'player.profile', 'pattern' => 'player.profile*', 'label' => 'Profil', 'icon' => 'fa-user-gear'],
            ['route' => 'player.apk', 'pattern' => 'player.apk*', 'label' => 'Unduh APK', 'icon' => 'fa-mobile-screen-button'],
            ['route' => 'info.news', 'pattern' => 'info.news', 'label' => 'Berita', 'icon' => 'fa-newspaper'],
            ['route' => 'info.status', 'pattern' => 'info.status', 'label' => 'Status', 'icon' => 'fa-signal'],
            ['route' => 'info.faq', 'pattern' => 'info.faq', 'label' => 'FAQ', 'icon' => 'fa-circle-question'],
        ];
    @endphp

    <!-- Top Frosted Glass Navbar -->
    <header class="sticky top-0 z-40 bg-ninja-surface/85 backdrop-blur-xl border-b border-white/[0.08] shadow-lg shadow-black/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">

                <!-- Brand Identity -->
                <a href="{{ route('player.dashboard') }}" class="flex items-center gap-3 group flex-shrink-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-lg font-black shadow-glow-orange group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div>
                        <div class="font-title font-bold text-base sm:text-lg tracking-tight text-white group-hover:text-ninja-orange transition-colors leading-none">
                            NINJA HEROES
                        </div>
                        <div class="text-[10px] uppercase font-bold tracking-widest text-ninja-cyan mt-0.5">
                            Shinobi Portal
                        </div>
                    </div>
                </a>

                <!-- Live Player Resource HUD (Desktop) -->
                <div class="hidden lg:flex items-center gap-2.5">
                    <!-- Stamina + Instant Ramen -->
                    <div class="flex items-center bg-white/[0.04] border border-white/10 rounded-xl pl-3 pr-1.5 py-1 text-xs font-semibold gap-2">
                        <i class="fa-solid fa-bolt text-amber-400"></i>
                        <span class="font-mono text-slate-200">{{ $player->stamina ?? 100 }}<span class="text-slate-500">/150</span></span>
                        <form action="{{ route('player.ramen') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-ninja-orange/20 text-orange-300 border border-ninja-orange/40 hover:bg-ninja-orange hover:text-white transition-all text-[11px] font-bold" title="Klaim Ramen Ichiraku (+50 Stamina)">
                                +50 Ramen
                            </button>
                        </form>
                    </div>

                    <!-- Silver -->
                    <div class="flex items-center bg-white/[0.04] border border-white/10 rounded-xl px-3 py-1.5 text-xs font-semibold gap-2" title="Saldo Silver">
                        <i class="fa-solid fa-coins text-slate-300"></i>
                        <span class="text-slate-100 font-mono">{{ number_format($player->silver ?? 0) }}</span>
                    </div>

                    <!-- Gold -->
                    <div class="flex items-center bg-amber-500/10 border border-amber-500/30 rounded-xl px-3 py-1.5 text-xs font-semibold gap-2" title="Saldo Gold">
                        <i class="fa-solid fa-gem text-amber-400"></i>
                        <span class="text-amber-300 font-mono font-bold">{{ number_format($player->gold ?? 0) }}</span>
                    </div>

                    <!-- Active Leader Chip -->
                    @if($mn)
                        <a href="{{ route('player.team') }}" class="flex items-center gap-2 bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 rounded-xl px-2.5 py-1 transition-colors" title="Shinobi Utama">
                            <div class="w-7 h-7 rounded-lg overflow-hidden ninja-frame-{{ $mn->grade }} bg-slate-950 flex-shrink-0">
                                <img src="{{ asset('images/ninja_heads/' . ($mn->xmlfile ?? 'mingren') . '_h.png') }}"
                                     alt="{{ $mn->name }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                            </div>
                            <div class="text-[11px] leading-tight">
                                <div class="font-bold text-white truncate max-w-[95px]">{{ $mn->name }}</div>
                                <span class="text-[10px] font-mono font-bold text-ninja-orange">Lv.{{ $mainNinja->level }}</span>
                            </div>
                        </a>
                    @endif
                </div>

                <!-- Right Profile & Actions -->
                <div class="flex items-center gap-2 sm:gap-2.5">
                    @if($player->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500/15 text-amber-300 border border-amber-500/40 hover:bg-amber-400 hover:text-slate-950 font-bold text-xs transition-all">
                            <i class="fa-solid fa-crown"></i>
                            <span class="hidden sm:inline">GM Console</span>
                        </a>
                    @endif

                    <div class="flex items-center gap-2 pl-2 sm:pl-2.5 border-l border-white/10">
                        <div class="hidden sm:block text-right leading-tight">
                            <div class="text-xs font-bold text-white truncate max-w-[110px]">{{ $player->username }}</div>
                            <div class="text-[10px] font-mono text-slate-400">Lv.{{ $player->level }} · VIP {{ $player->vip_level }}</div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="w-9 h-9 rounded-xl bg-white/[0.04] hover:bg-rose-500/20 hover:text-rose-300 hover:border-rose-500/40 border border-white/10 flex items-center justify-center text-xs text-slate-400 transition-all" title="Keluar Akun">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Mobile Resource Strip -->
            <div class="flex lg:hidden items-center justify-between gap-2 py-2 border-t border-white/[0.06] text-[11px] font-mono overflow-x-auto">
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white/[0.04] border border-white/10 text-slate-200">
                        <i class="fa-solid fa-bolt text-amber-400"></i> {{ $player->stamina ?? 100 }}/150
                    </span>
                    <form action="{{ route('player.ramen') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-2 py-0.5 rounded-lg bg-ninja-orange/20 border border-ninja-orange/40 text-orange-300 font-sans font-bold text-[10px]">
                            +Ramen
                        </button>
                    </form>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white/[0.04] border border-white/10 text-slate-200">
                        <i class="fa-solid fa-coins text-slate-400"></i> {{ number_format($player->silver ?? 0) }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 font-bold">
                        <i class="fa-solid fa-gem text-amber-400"></i> {{ number_format($player->gold ?? 0) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Secondary Navigation Bar -->
        <nav class="bg-slate-950/55 border-t border-white/[0.06]" aria-label="Menu Utama Shinobi">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-1.5 py-2 overflow-x-auto no-scrollbar">
                @foreach($navItems as $item)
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

    <!-- Global Unclaimed Gold Notice Banner -->
    @if(!request()->routeIs('player.dashboard') && isset($globalNotice) && $globalNotice && $globalNotice->reward_gold > 0 && empty($hasClaimedGlobalNotice))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <a href="{{ route('player.dashboard') }}" class="p-3.5 rounded-2xl bg-gradient-to-r from-amber-500/20 via-ninja-card/90 to-amber-500/10 border border-amber-500/40 text-amber-300 text-xs flex items-center justify-between gap-3 hover:border-amber-400 transition-all group">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 font-extrabold text-[10px] whitespace-nowrap">
                        HADIAH GOLD
                    </span>
                    <span class="font-bold text-white group-hover:text-amber-300 transition-colors truncate">{{ $globalNotice->title }}</span>
                    <span class="text-slate-400 hidden sm:inline">· Klaim gratis +{{ number_format($globalNotice->reward_gold) }} Gold!</span>
                </div>
                <span class="text-xs font-bold text-amber-300 flex items-center gap-1.5 whitespace-nowrap">
                    Klaim Sekarang <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                </span>
            </a>
        </div>
    @endif

    <!-- Flash Notifications -->
    @if(session('success') || session('error') || session('info'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full space-y-2.5">
            @if(session('success'))
                <div role="status" class="alert-box p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md transition-all animate-fade-in">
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
                <div role="alert" class="alert-box p-4 rounded-2xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md transition-all animate-fade-in">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-exclamation text-rose-400 text-base"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-rose-300/70 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
            @if(session('info'))
                <div role="status" class="alert-box p-4 rounded-2xl bg-cyan-500/15 border border-cyan-500/35 text-cyan-200 text-xs sm:text-sm flex items-center justify-between gap-3 backdrop-blur-md transition-all animate-fade-in">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-info text-cyan-400 text-base"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert class="text-cyan-300/70 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
        </div>
    @endif

    <!-- Main View Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @yield('content')
    </main>

    <!-- Modern Footer -->
    <footer class="bg-slate-950/70 border-t border-white/[0.06] py-5 text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span class="font-semibold text-slate-300">Ninja Heroes Private Server</span>
                <span>· Portal Web &amp; Sinkronisasi Real-Time APK</span>
            </div>
            <div class="font-mono text-[11px] text-slate-500">
                Laravel 10 · Vite · Tailwind CSS
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
