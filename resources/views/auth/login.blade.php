<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Ninja Heroes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 relative overflow-x-hidden">

    <div class="fixed -top-32 -left-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -right-32 w-96 h-96 rounded-full bg-ninja-cyan/15 blur-3xl pointer-events-none"></div>

    <main class="w-full max-w-md glass-panel p-6 sm:p-8 space-y-6 animate-fade-in relative z-10">

        <!-- Header Brand Ringkas -->
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-xl font-black shadow-glow-orange mx-auto">
                <i class="fa-solid fa-fire-flame-curved"></i>
            </div>
            <h1 class="font-title font-bold text-2xl text-white">Masuk ke Ninja Heroes</h1>
            <p class="text-xs text-slate-400">Satu akun untuk Web Portal &amp; Game APK Android</p>
        </div>

        @if($errors->any())
            <div role="alert" class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-rose-400"></i><span>{{ $errors->first() }}</span></div>
                <button type="button" data-dismiss-alert class="text-rose-300 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        <!-- Form Login Simpel -->
        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-xs font-semibold text-slate-300 mb-1.5">Username atau Email</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                        <i class="fa-solid fa-user text-xs"></i>
                    </span>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                           class="input-ninja pl-10" placeholder="Masukkan username">
                </div>
            </div>

            <div>
                <label for="loginPassword" class="block text-xs font-semibold text-slate-300 mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                        <i class="fa-solid fa-lock text-xs"></i>
                    </span>
                    <input id="loginPassword" type="password" name="password" required autocomplete="current-password"
                           class="input-ninja pl-10 pr-10" placeholder="••••••••">
                    <button type="button" data-toggle-password="#loginPassword" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300" aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs text-slate-400">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="remember" @if(old('remember')) checked @endif>
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('quick.switch', 'player') }}" class="text-cyan-300 hover:text-cyan-200 font-semibold">
                    Coba Akun Demo →
                </a>
            </div>

            <button type="submit" class="w-full btn-ninja-primary py-3 text-sm">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk Sekarang
            </button>
        </form>

        <!-- Action Bawah -->
        <div class="pt-4 border-t border-white/10 space-y-3 text-center">
            <p class="text-xs text-slate-400">
                Belum punya akun?
                <a href="{{ route('register') }}" class="text-ninja-orange hover:text-amber-400 font-bold ml-1">Daftar Akun Baru</a>
            </p>

            <div class="flex items-center justify-center gap-3 pt-1 text-xs">
                <a href="{{ route('public.download') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 hover:bg-cyan-400 hover:text-slate-950 font-bold transition-all">
                    <i class="fa-solid fa-download"></i> Download APK
                </a>
                <a href="{{ route('info.status') }}" class="text-slate-400 hover:text-white">Status Server</a>
                <span class="text-slate-600">·</span>
                <a href="{{ route('info.faq') }}" class="text-slate-400 hover:text-white">FAQ</a>
            </div>
        </div>
    </main>

</body>
</html>
