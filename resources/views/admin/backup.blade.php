@extends('layouts.admin')

@section('title', 'Backup & Restore Database - GM Panel')

@section('content')
<div class="max-w-5xl mx-auto space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Backup &amp; Restore Database</h1>
        <p class="text-xs text-slate-400">
            Simpan seluruh data pemain &amp; server (<code>{{ $dbName }}</code> · {{ $tableCount }} tabel) ke file <code>.sql</code> untuk pindah antara PC Lokal dan Hosting Baru dengan aman.
        </p>
    </div>

    <!-- 2 Kartu Aksi Utama: Backup vs Restore -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

        <!-- KARTU 1: BUAT & DOWNLOAD BACKUP -->
        <div class="glass-panel p-6 flex flex-col justify-between space-y-4 border-emerald-500/30">
            <div class="space-y-2">
                <div class="w-11 h-11 rounded-xl bg-emerald-500/15 text-emerald-300 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-file-arrow-down"></i>
                </div>
                <h2 class="font-title font-bold text-lg text-white">1. Backup Database Sekarang</h2>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Unduh file <code>.sql</code> ke komputer Anda atau simpan titik aman di server sebelum melakukan perubahan besar / pindah hosting.
                </p>
            </div>

            <form action="{{ route('admin.backup.create') }}" method="POST" class="space-y-2.5 pt-2 border-t border-white/10">
                @csrf
                <input type="hidden" name="download_direct" id="dlDirectFlag" value="1">

                <button type="submit"
                        onclick="document.getElementById('dlDirectFlag').value='1';"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-download"></i> Download File Backup (.sql)
                </button>

                <button type="submit"
                        onclick="document.getElementById('dlDirectFlag').value='0';"
                        class="w-full btn-ninja-secondary py-2 text-xs">
                    <i class="fa-solid fa-floppy-disk text-cyan-300"></i> Simpan Titik Aman di Server
                </button>
            </form>
        </div>

        <!-- KARTU 2: UPLOAD & RESTORE DATABASE -->
        <div class="glass-panel p-6 flex flex-col justify-between space-y-4 border-amber-500/30">
            <form action="{{ route('admin.backup.restore') }}" method="POST" enctype="multipart/form-data" class="flex flex-col justify-between h-full space-y-4" onsubmit="return confirm('Restore database dari file SQL yang dipilih? Data saat ini akan digantikan.')">
                @csrf
                <div class="space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-amber-500/15 text-amber-300 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-file-arrow-up"></i>
                    </div>
                    <div>
                        <h2 class="font-title font-bold text-lg text-white">2. Upload &amp; Restore (.sql)</h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Unggah file backup <code>.sql</code> dari PC/Hosting lama untuk memulihkan seluruh akun pemain, ninja, dan konfigurasi.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">Pilih File Backup (.sql)</label>
                        <input type="file" name="sql_file" accept=".sql,.txt" required class="input-ninja text-xs py-2">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="auto_backup_first" value="1" checked>
                        <span>Buat backup pengaman otomatis sebelum restore</span>
                    </label>
                </div>

                <div class="pt-2 border-t border-white/10">
                    <button type="submit" class="w-full btn-ninja-gold py-2.5 text-xs sm:text-sm">
                        <i class="fa-solid fa-rotate-left"></i> Mulai Restore Database
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Daftar Titik Aman (Snapshot) di Server -->
    <div class="glass-panel p-5 space-y-3">
        <h2 class="font-title font-bold text-base text-white">Daftar Titik Aman Tersimpan ({{ count($backups) }})</h2>

        @if(empty($backups))
            <div class="py-8 text-center text-xs text-slate-500">
                Belum ada snapshot tersimpan di server. Klik <strong>Simpan Titik Aman di Server</strong> di atas untuk membuat.
            </div>
        @else
            <div class="space-y-2">
                @foreach($backups as $b)
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-mono font-bold text-white">{{ $b['name'] }}</div>
                            <div class="text-[11px] text-slate-400">{{ $b['date'] }} · {{ number_format($b['size_kb'], 1) }} KB</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.backup.download', $b['name']) }}" class="btn-ninja-secondary py-1.5 px-3 text-xs">
                                <i class="fa-solid fa-download text-cyan-300"></i> Download
                            </a>

                            <form action="{{ route('admin.backup.restore') }}" method="POST" class="inline" onsubmit="return confirm('Restore database ke titik aman {{ $b['name'] }}?')">
                                @csrf
                                <input type="hidden" name="saved_file" value="{{ $b['name'] }}">
                                <input type="hidden" name="auto_backup_first" value="1">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-bold transition-all">
                                    Restore Ini
                                </button>
                            </form>

                            <form action="{{ route('admin.backup.destroy', $b['name']) }}" method="POST" class="inline" onsubmit="return confirm('Hapus file backup {{ $b['name'] }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ninja-danger py-1.5 px-2.5">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection

