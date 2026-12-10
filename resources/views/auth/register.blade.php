<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Ninja Heroes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 relative overflow-x-hidden">

    <div class="fixed -top-32 -right-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -left-32 w-96 h-96 rounded-full bg-purple-500/15 blur-3xl pointer-events-none"></div>

    <main class="w-full max-w-md glass-panel p-6 sm:p-8 space-y-5 animate-fade-in relative z-10">

        <div class="text-center space-y-1.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-ninja-orange to-amber-400 flex items-center justify-center text-slate-950 text-xl font-black shadow-glow-orange mx-auto">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 class="font-title font-bold text-2xl text-white">Daftar Akun Baru</h1>
            <p class="text-xs text-slate-400">Gratis bonus awal <strong class="text-amber-300">500 Gold</strong> &amp; <strong class="text-slate-200">50.000 Silver</strong></p>
        </div>

        @if($errors->any())
            <div role="alert" class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-rose-400"></i><span>{{ $errors->first() }}</span></div>
                <button type="button" data-dismiss-alert class="text-rose-300 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label for="regUsername" class="block text-xs font-semibold text-slate-300 mb-1">Username <span class="text-rose-400">*</span></label>
                <input id="regUsername" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                       class="input-ninja" placeholder="Contoh: sasuke123">
            </div>

            <div>
                <label for="regEmail" class="block text-xs font-semibold text-slate-300 mb-1">Email <span class="text-slate-500 font-normal">(Boleh dikosongkan)</span></label>
                <input id="regEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
                       class="input-ninja" placeholder="opsional@email.com">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="regPassword" class="block text-xs font-semibold text-slate-300 mb-1">Password <span class="text-rose-400">*</span></label>
                    <input id="regPassword" type="password" name="password" required autocomplete="new-password"
                           class="input-ninja" placeholder="Min. 4 karakter">
                </div>
                <div>
                    <label for="regPasswordConfirm" class="block text-xs font-semibold text-slate-300 mb-1">Ulangi Password <span class="text-rose-400">*</span></label>
                    <input id="regPasswordConfirm" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="input-ninja" placeholder="Ketik ulang">
                </div>
            </div>

            <button type="submit" class="w-full btn-ninja-primary py-3 text-sm mt-1">
                <i class="fa-solid fa-check"></i> Buat Akun &amp; Mulai Main
            </button>
        </form>

        <p class="pt-3 border-t border-white/10 text-center text-xs text-slate-400">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-ninja-cyan hover:text-cyan-300 font-bold ml-1">Masuk di sini</a>
        </p>
    </main>

</body>
</html>
