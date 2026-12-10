<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Maintenance - Ninja Heroes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-x-hidden">
    <div class="fixed -top-32 -left-32 w-96 h-96 rounded-full bg-amber-500/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -right-32 w-96 h-96 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>

    <main class="w-full max-w-lg glass-panel p-7 sm:p-9 text-center space-y-5 relative z-10 border-amber-500/40">
        <div class="w-16 h-16 rounded-2xl bg-amber-500/15 border border-amber-400/40 text-amber-300 flex items-center justify-center text-3xl mx-auto">
            <i class="fa-solid fa-screwdriver-wrench"></i>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full bg-amber-500/20 text-amber-300 text-xs font-bold">
                MODE MAINTENANCE AKTIF
            </span>
            <h1 class="font-title font-bold text-2xl sm:text-3xl text-white">Server Sedang Dalam Perbaikan</h1>
            <p class="text-sm text-slate-300 leading-relaxed whitespace-pre-line">
                {{ $maintenanceMessage }}
            </p>
        </div>

        @if(!empty($maintenanceState['updated_at']))
            <div class="text-xs text-slate-500 font-mono">
                Diperbarui: {{ $maintenanceState['updated_at'] }}
            </div>
        @endif

        <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-center gap-3 text-xs">
            <button type="button" onclick="location.reload()" class="btn-ninja-secondary py-2 px-4">
                <i class="fa-solid fa-rotate"></i> Cek Lagi
            </button>
            <a href="{{ route('login') }}" class="text-slate-400 hover:text-amber-300 transition-colors">
                Login Game Master →
            </a>
        </div>
    </main>
</body>
</html>

