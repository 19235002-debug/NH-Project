<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Ninja Heroes Private Server</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-x-hidden">

    <!-- Ambient Glow Orbs -->
    <div class="fixed -top-32 -right-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -left-32 w-96 h-96 rounded-full bg-purple-500/15 blur-3xl pointer-events-none"></div>

    <main class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 glass-panel overflow-hidden animate-fade-in relative z-10">

        <!-- Left Starter Pack Showcase -->
        <section class="lg:col-span-5 relative p-7 sm:p-10 flex flex-col justify-between overflow-hidden bg-gradient-to-br from-slate-900 via-ninja-surface to-slate-950 border-b lg:border-b-0 lg:border-r border-white/10">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_25%_20%,rgba(251,191,36,0.16),transparent_55%),radial-gradient(circle_at_80%_85%,rgba(255,90,31,0.15),transparent_55%)] pointer-events-none"></div>

            <!-- Brand -->
            <div class="relative z-10 flex items-center gap-3">
                <a href="{{ route('login') }}" class="flex items-center gap-3 group">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-xl font-black shadow-glow-orange group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div>
                        <span class="font-title font-bold text-lg tracking-tight text-white block leading-none">NINJA HEROES</span>
                        <span class="text-[11px] font-semibold uppercase tracking-widest text-amber-400">Akademi Pendaftaran</span>
                    </div>
                </a>
            </div>

            <!-- Starter Bonus Highlights -->
            <div class="relative z-10 my-8 space-y-5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/35 text-[11px] font-bold text-amber-300">
                    <i class="fa-solid fa-gift text-amber-400"></i> Starter Pack Otomatis Aktif
                </div>

                <div>
                    <h2 class="font-title font-bold text-2xl sm:text-3xl text-white leading-tight">
                        Mulai Petualanganmu di Desa Konoha!
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2 leading-relaxed">
                        Satu akun berlaku penuh untuk login di <strong class="text-slate-200">Portal Web</strong> maupun langsung di dalam <strong class="text-slate-200">Game APK Android/Emulator</strong>.
                    </p>
                </div>

                <div class="space-y-2.5">
                    <div class="glass-panel-subtle p-3.5 flex items-center gap-3.5 border-amber-500/20">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-base flex-shrink-0">
                            <i class="fa-solid fa-gem"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">500 Gold &amp; 50.000 Silver</div>
                            <div class="text-[11px] text-slate-400">Modal awal rekrutmen di Ninja Hut</div>
                        </div>
                    </div>

                    <div class="glass-panel-subtle p-3.5 flex items-center gap-3.5 border-ninja-orange/20">
                        <div class="w-10 h-10 rounded-xl ninja-frame-B bg-slate-950 overflow-hidden flex-shrink-0">
                            <img src="{{ asset('images/ninja_heads/mingren_h.png') }}" alt="Naruto" class="w-full h-full object-cover">
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Starter Shinobi Siap Tempur</div>
                            <div class="text-[11px] text-slate-400">Langsung siap menantang Chapter 1 Konoha</div>
                        </div>
                    </div>

                    <div class="glass-panel-subtle p-3.5 flex items-center gap-3.5 border-cyan-500/20">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-base flex-shrink-0">
                            <i class="fa-solid fa-ticket"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Kode Redeem Aktif</div>
                            <div class="text-[11px] text-slate-400">Klaim kode <code class="text-amber-300 font-mono">NH2026</code> &amp; <code class="text-amber-300 font-mono">KONOHA</code> in-game</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-4 border-t border-white/10 text-xs text-slate-400 flex items-center justify-between">
                <span>Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="font-bold text-ninja-orange hover:text-amber-400 transition-colors">Masuk di sini →</a>
            </div>
        </section>

        <!-- Right Register Form -->
        <section class="lg:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <div class="mb-6">
                    <h1 class="font-title font-bold text-2xl sm:text-3xl text-white">Buat Akun Shinobi Baru</h1>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">Lengkapi formulir singkat di bawah untuk mendaftarkan karaktermu.</p>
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

                <form action="{{ route('register') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="regUsername" class="block text-xs font-semibold text-slate-300 mb-1.5">Username Shinobi <span class="text-rose-400">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                <i class="fa-solid fa-user-ninja text-xs"></i>
                            </span>
                            <input id="regUsername" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                class="input-ninja pl-10"
                                placeholder="Contoh: sasuke_uchiha">
                        </div>
                    </div>

                    <div>
                        <label for="regEmail" class="block text-xs font-semibold text-slate-300 mb-1.5">
                            Alamat Email <span class="text-slate-500 font-normal">(Opsional)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                <i class="fa-solid fa-envelope text-xs"></i>
                            </span>
                            <input id="regEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
                                class="input-ninja pl-10"
                                placeholder="shinobi@konoha.id">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="regPassword" class="block text-xs font-semibold text-slate-300 mb-1.5">Password <span class="text-rose-400">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                    <i class="fa-solid fa-lock text-xs"></i>
                                </span>
                                <input id="regPassword" type="password" name="password" required autocomplete="new-password"
                                    class="input-ninja pl-10 pr-9"
                                    placeholder="Min. 4 karakter">
                                <button type="button" data-toggle-password="#regPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-slate-300" aria-label="Tampilkan password">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="regPasswordConfirm" class="block text-xs font-semibold text-slate-300 mb-1.5">Ulangi Password <span class="text-rose-400">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                    <i class="fa-solid fa-shield-halved text-xs"></i>
                                </span>
                                <input id="regPasswordConfirm" type="password" name="password_confirmation" required autocomplete="new-password"
                                    class="input-ninja pl-10 pr-9"
                                    placeholder="Konfirmasi">
                                <button type="button" data-toggle-password="#regPasswordConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-slate-300" aria-label="Tampilkan konfirmasi password">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full btn-ninja-primary py-3 text-sm mt-2">
                        <i class="fa-solid fa-user-plus"></i> Daftar &amp; Klaim Starter Pack
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-400">
                    Sudah terdaftar sebelumnya?
                    <a href="{{ route('login') }}" class="text-ninja-cyan hover:text-cyan-300 font-bold ml-1 transition-colors">Masuk ke Akun</a>
                </p>
            </div>
        </section>
    </main>

</body>
</html>
