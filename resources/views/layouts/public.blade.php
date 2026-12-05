<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Ninja Heroes Private Server')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen relative overflow-x-hidden">
    <div class="fixed -top-32 -left-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -right-32 w-96 h-96 rounded-full bg-ninja-cyan/15 blur-3xl pointer-events-none"></div>

    @php
        $pub = [
            ['route' => 'info.news', 'label' => 'Berita', 'icon' => 'fa-newspaper'],
            ['route' => 'info.status', 'label' => 'Status Server', 'icon' => 'fa-signal'],
            ['route' => 'info.faq', 'label' => 'Panduan & FAQ', 'icon' => 'fa-circle-question'],
            ['route' => 'public.download', 'label' => 'Unduh APK', 'icon' => 'fa-download'],
        ];
    @endphp

    <header class="sticky top-0 z-40 bg-ninja-surface/85 backdrop-blur-xl border-b border-white/[0.08]">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2 font-title font-bold text-white">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950"><i class="fa-solid fa-fire-flame-curved"></i></span>
                NINJA HEROES
            </a>
            <nav class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                @foreach($pub as $item)
                    <a href="{{ route($item['route']) }}" class="nav-pill {{ request()->routeIs($item['route']) ? 'nav-pill-active' : '' }}">
                        <i class="fa-solid {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
                @auth
                    <a href="{{ url('/') }}" class="nav-pill"><i class="fa-solid fa-house"></i><span>Portal</span></a>
                @else
                    <a href="{{ route('login') }}" class="nav-pill"><i class="fa-solid fa-right-to-bracket"></i><span>Masuk</span></a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-8 relative z-10">
        @yield('content')
    </main>

    <footer class="text-center text-[11px] text-slate-500 py-6 relative z-10">Ninja Heroes New Era Private Server</footer>
</body>
</html>

