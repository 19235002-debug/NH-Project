<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Ninja Heroes Private Server</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-x-hidden">

    <!-- Ambient Glow Orbs -->
    <div class="fixed -top-32 -left-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -right-32 w-96 h-96 rounded-full bg-ninja-cyan/15 blur-3xl pointer-events-none"></div>

    <main class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 glass-panel overflow-hidden animate-fade-in relative z-10">

        <!-- Left Showcase Column -->
        <section class="lg:col-span-5 relative p-7 sm:p-10 flex flex-col justify-between overflow-hidden bg-gradient-to-br from-slate-900 via-ninja-surface to-slate-950 border-b lg:border-b-0 lg:border-r border-white/10">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(255,90,31,0.18),transparent_55%),radial-gradient(circle_at_80%_85%,rgba(6,182,212,0.14),transparent_55%)] pointer-events-none"></div>

            <!-- Top Brand -->
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-xl font-black shadow-glow-orange">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div>
                        <span class="font-title font-bold text-lg tracking-tight text-white block leading-none">NINJA HEROES</span>
                        <span class="text-[11px] font-semibold uppercase tracking-widest text-ninja-cyan">New Era Private Server</span>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-bold text-emerald-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> S1 Online
                </span>
            </div>

            <!-- Hero Visual & Shinobi Roster -->
            <div class="relative z-10 my-8 space-y-5">
                <div class="flex items-center -space-x-2.5">
                    @foreach(['mingren', 'zuozhu', 'bofengshuimen', 'ban', 'shibaiotsutsuki'] as $idx => $head)
                        <div class="w-12 h-12 rounded-2xl bg-slate-950 overflow-hidden ring-2 ring-slate-900 {{ $idx >= 3 ? 'ninja-frame-UR' : 'ninja-frame-SSS' }} shadow-lg">
                            <img src="{{ asset('images/ninja_heads/' . $head . '_h.png') }}"
                                 alt=""
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                    @endforeach
                    <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center justify-center text-[11px] font-mono font-bold text-amber-300 ring-2 ring-slate-900">
                        220+
                    </div>
                </div>

                <div>
                    <h2 class="font-title font-bold text-2xl sm:text-3xl text-white leading-tight">
                        Kendalikan Dunia Shinobi dari Web &amp; Mobile APK
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2.5 leading-relaxed">
                        Sinkronisasi real-time 100% antara portal web modern dan aplikasi Android/Emulator. Rekrut Shinobi UR, atur formasi 12-slot deploy, dan taklukkan Menara Ujian.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <div class="glass-panel-subtle p-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-pink-500/15 text-pink-400 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-crown"></i>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Pity UR 50x</div>
                            <div class="text-[10px] text-slate-400">100% Jaminan UR</div>
                        </div>
                    </div>
                    <div class="glass-panel-subtle p-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-ninja-cyan/15 text-ninja-cyan flex items-center justify-center text-sm">
                            <i class="fa-solid fa-bolt"></i>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Live Sync</div>
                            <div class="text-[10px] text-slate-400">Web &amp; APK Otentik</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Download APK Quick Link -->
            <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between gap-3 text-xs">
                <span class="text-slate-400">Main di Android / LDPlayer?</span>
                <a href="{{ route('public.download') }}" class="inline-flex items-center gap-1.5 font-bold text-ninja-cyan hover:text-cyan-300 transition-colors">
                    <i class="fa-solid fa-download"></i> Unduh APK Client
                </a>
            </div>
        </section>

        <!-- Right Login Form Column -->
        <section class="lg:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <div class="mb-6">
                    <h1 class="font-title font-bold text-2xl sm:text-3xl text-white">Selamat Datang Kembali</h1>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">Masuk menggunakan akun Shinobi atau beralih instan dengan akses cepat.</p>
                </div>

                <!-- Quick Access Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
                    <a href="{{ route('quick.switch', 'player') }}" class="group p-3.5 rounded-xl bg-gradient-to-br from-cyan-500/10 to-blue-600/5 border border-cyan-500/30 hover:border-cyan-400 transition-all flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-base group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-gamepad"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white group-hover:text-cyan-300 transition-colors">Akses Cepat Player</div>
                            <div class="text-[11px] text-slate-400 truncate">Gacha, Team &amp; Arena</div>
                        </div>
                    </a>

                    <a href="{{ route('quick.switch', 'admin') }}" class="group p-3.5 rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-600/5 border border-amber-500/30 hover:border-amber-400 transition-all flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-base group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white group-hover:text-amber-300 transition-colors">Mode Game Master</div>
                            <div class="text-[11px] text-slate-400 truncate">Kontrol Penuh Server</div>
                        </div>
                    </a>
                </div>

                <!-- Divider -->
                <div class="relative my-6 text-center">
                    <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-white/10"></div></div>
                    <span class="relative bg-ninja-card px-3 text-[11px] uppercase tracking-wider text-slate-500 font-bold">Atau Masuk dengan Kredensial</span>
                </div>

                @if($errors->any())
                    <div role="alert" class="mb-5 p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-400 text-sm"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                        <button type="button" data-dismiss-alert class="text-rose-300 hover:text-white">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-300 mb-1.5">Username atau Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                <i class="fa-solid fa-user text-xs"></i>
                            </span>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                class="input-ninja pl-10"
                                placeholder="Masukkan username atau email">
                        </div>
                    </div>

                    <div>
                        <label for="loginPassword" class="block text-xs font-semibold text-slate-300 mb-1.5">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                            <input id="loginPassword" type="password" name="password" required autocomplete="current-password"
                                class="input-ninja pl-10 pr-10"
                                placeholder="••••••••">
                            <button type="button" data-toggle-password="#loginPassword" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300 transition-colors" aria-label="Tampilkan password">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-400 pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember" @if(old('remember')) checked @endif>
                            <span>Ingat sesi masuk saya</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full btn-ninja-primary py-3 text-sm">
                        <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Portal Shinobi
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-400">
                    Belum memiliki akun Shinobi?
                    <a href="{{ route('register') }}" class="text-ninja-orange hover:text-amber-400 font-bold ml-1 transition-colors">Daftar Akun Baru →</a>
                </p>
            </div>
        </section>
    </main>

</body>
</html>
