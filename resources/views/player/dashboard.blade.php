@extends('layouts.player')

@section('title', 'Dashboard Shinobi - Ninja Heroes')

@section('content')
@php
    /** @var \App\Models\User $user */
    /** @var \App\Models\ServerNotice|null $notice */
    /** @var \App\Models\PlayerNinja|null $highestGradeNinja */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerNinja> $deployedNinjas */
@endphp
<div class="space-y-6 animate-fade-in">

    <!-- Server Notice & Gold Airdrop Banner -->
    @if($notice && !($notice->reward_gold > 0 && $hasClaimedNotice))
        <div id="playerNoticeBanner" class="glass-panel p-4 sm:p-5 border {{ $notice->reward_gold > 0 ? 'border-amber-500/45 bg-gradient-to-r from-amber-500/15 via-ninja-card/90 to-ninja-card/90' : 'border-l-4 border-l-ninja-orange' }} flex flex-col md:flex-row items-start md:items-center justify-between gap-4 transition-all duration-300">
            <div class="flex items-start gap-3.5 flex-1 min-w-0">
                <span class="w-11 h-11 rounded-2xl {{ $notice->reward_gold > 0 ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'bg-ninja-orange/20 text-ninja-orange border border-ninja-orange/30' }} flex items-center justify-center text-lg flex-shrink-0">
                    <i class="fa-solid {{ $notice->reward_gold > 0 ? 'fa-gift' : 'fa-bullhorn' }}"></i>
                </span>
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs sm:text-sm font-bold {{ $notice->reward_gold > 0 ? 'text-amber-300' : 'text-white' }}">
                            {{ $notice->title }}
                        </span>
                        @if($notice->reward_gold > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-400/20 text-amber-300 border border-amber-400/40 inline-flex items-center gap-1">
                                <i class="fa-solid fa-gem text-amber-400"></i>
                                +{{ number_format($notice->reward_gold) }} Gold Gratis
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 leading-relaxed whitespace-pre-line">{{ $notice->content }}</p>
                    <div class="text-[11px] text-slate-500 font-mono flex items-center gap-1.5">
                        <i class="fa-regular fa-clock"></i>
                        <span>{{ \Carbon\Carbon::parse($notice->created_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-shrink-0 self-end md:self-center">
                @if($notice->reward_gold > 0 && !$hasClaimedNotice)
                    <form action="{{ route('player.notice.claim', $notice->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-ninja-gold px-4 py-2 text-xs font-extrabold">
                            <i class="fa-solid fa-gift"></i>
                            <span>Klaim +{{ number_format($notice->reward_gold) }} Gold</span>
                        </button>
                    </form>
                @endif
                <button type="button" onclick="dismissNotice('playerNoticeBanner')" class="w-8 h-8 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 flex items-center justify-center transition-colors" title="Tutup pengumuman">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- Hero Bento Section -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Welcome & Quick Actions Card -->
        <div class="lg:col-span-7 glass-panel p-6 sm:p-8 relative overflow-hidden flex flex-col justify-between">
            <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-ninja-orange/15 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-ninja-cyan/10 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ninja-cyan/15 border border-ninja-cyan/30 text-xs font-bold text-cyan-300">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                        Desa Level {{ $user->level }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-xs font-bold text-amber-300">
                        <i class="fa-solid fa-crown text-[10px]"></i> VIP {{ $user->vip_level }}
                    </span>
                </div>

                <div>
                    <h1 class="font-title font-bold text-2xl sm:text-4xl text-white tracking-tight">
                        Selamat Datang, <span class="bg-gradient-to-r from-ninja-orange to-amber-400 bg-clip-text text-transparent">{{ $user->username }}</span>!
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2.5 max-w-xl leading-relaxed">
                        Kelola markas Shinobi secara instan. Semua rekrutmen Gacha, peningkatan level ninja, kombinasi grade, dan pengaturan jutsu langsung tersinkronisasi dengan karakter in-game Anda.
                    </p>
                </div>
            </div>

            <div class="relative z-10 flex flex-wrap items-center gap-3 pt-6 mt-4 border-t border-white/[0.07]">
                <a href="{{ route('player.gacha') }}" class="btn-ninja-primary">
                    <i class="fa-solid fa-torii-gate"></i> Rekrut Shinobi
                </a>
                <a href="{{ route('player.arena') }}" class="btn-ninja-cyan">
                    <i class="fa-solid fa-khanda"></i> Menara Ujian (Lt. {{ $user->exam_floor }})
                </a>
                <a href="{{ route('player.team') }}" class="btn-ninja-secondary">
                    <i class="fa-solid fa-users"></i> Formasi Tim
                </a>
            </div>
        </div>

        <!-- Active Main Shinobi Card -->
        <div class="lg:col-span-5 glass-panel p-6 relative overflow-hidden flex flex-col justify-between border-ninja-orange/30">
            @if($user->mainNinja && $user->mainNinja->master)
                @php
                    $main = $user->mainNinja;
                    $master = $main->master;
                @endphp
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-ninja-orange"></i> Leader Formasi Aktif
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold badge-grade-{{ $master->grade }}">
                            GRADE {{ $master->grade }}
                        </span>
                    </div>

                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-16 h-16 rounded-2xl ninja-frame-{{ $master->grade }} bg-slate-950 overflow-hidden shadow-lg flex-shrink-0">
                            <img src="{{ asset('images/ninja_heads/' . ($master->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt="{{ $master->name }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-title font-bold text-lg text-white truncate">{{ $master->name }}</h2>
                            <div class="text-xs text-slate-400 flex items-center gap-2 mt-0.5">
                                <span class="font-mono text-amber-300 font-semibold">Lv. {{ $main->level }}</span>
                                <span>·</span>
                                <span>Elemen {{ $master->element ?? 'Neutral' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stats 2x2 -->
                    <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-950/65 border border-white/[0.06] font-mono text-xs">
                        <div class="flex justify-between items-center px-1">
                            <span class="text-slate-500 font-sans text-[11px] font-semibold">ATK</span>
                            <span class="font-bold text-white">{{ number_format($main->atk) }}</span>
                        </div>
                        <div class="flex justify-between items-center px-1">
                            <span class="text-slate-500 font-sans text-[11px] font-semibold">DEF</span>
                            <span class="font-bold text-white">{{ number_format($main->def) }}</span>
                        </div>
                        <div class="flex justify-between items-center px-1">
                            <span class="text-slate-500 font-sans text-[11px] font-semibold">HP</span>
                            <span class="font-bold text-emerald-300">{{ number_format($main->hp) }}</span>
                        </div>
                        <div class="flex justify-between items-center px-1">
                            <span class="text-slate-500 font-sans text-[11px] font-semibold">AGI</span>
                            <span class="font-bold text-cyan-300">{{ number_format($main->speed) }}</span>
                        </div>
                    </div>
                </div>

                <!-- 3-Slot Lineup Preview -->
                <div class="mt-4 pt-3.5 border-t border-white/[0.08] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] text-slate-400 font-semibold">Lineup 3 Slot:</span>
                        <div class="flex items-center gap-1.5">
                            @foreach([1, 2, 3] as $sNum)
                                @php $sNinja = $deployedNinjas->firstWhere('is_main', $sNum); @endphp
                                @if($sNinja && $sNinja->master)
                                    <div class="w-8 h-8 rounded-lg ninja-frame-{{ $sNinja->master->grade }} bg-slate-950 overflow-hidden" title="Slot {{ $sNum }}: {{ $sNinja->master->name }}">
                                        <img src="{{ asset('images/ninja_heads/' . ($sNinja->master->xmlfile ?? 'mingren') . '_h.png') }}"
                                             alt="{{ $sNinja->master->name }}"
                                             class="w-full h-full object-cover"
                                             onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                                    </div>
                                @else
                                    <div class="w-8 h-8 rounded-lg border border-dashed border-white/20 bg-slate-950/50 flex items-center justify-center text-[10px] text-slate-500 font-mono font-bold" title="Slot {{ $sNum }} Kosong">
                                        {{ $sNum }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('player.team') }}" class="text-xs font-bold text-ninja-cyan hover:text-cyan-300 transition-colors">
                        Kelola →
                    </a>
                </div>
            @else
                <div class="my-auto text-center py-6 space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-white/5 border border-white/10 mx-auto flex items-center justify-center text-2xl text-slate-400">
                        <i class="fa-solid fa-user-ninja"></i>
                    </div>
                    <div class="text-sm font-bold text-white">Belum Ada Leader Tempur</div>
                    <p class="text-xs text-slate-400">Pilih Shinobi utama Anda melalui halaman Formasi Tim.</p>
                    <a href="{{ route('player.team') }}" class="btn-ninja-secondary text-xs py-2">Atur Formasi Tim</a>
                </div>
            @endif
        </div>
    </div>

    <!-- KPI Metrics Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-panel p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-blue-500/15 border border-blue-500/25 text-blue-400 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs text-slate-400 font-medium">Koleksi Shinobi</div>
                <div class="text-lg sm:text-xl font-bold text-white font-mono">{{ number_format($totalNinjas) }} <span class="text-xs font-sans font-normal text-slate-500">Unit</span></div>
            </div>
        </div>

        <div class="glass-panel p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-pink-500/15 border border-pink-500/25 text-pink-400 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-crown"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs text-slate-400 font-medium">Shinobi Tertinggi</div>
                <div class="text-sm sm:text-base font-bold text-pink-300 truncate">
                    {{ $highestGradeNinja?->master?->name ?? 'Belum ada' }}
                </div>
            </div>
        </div>

        <div class="glass-panel p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-amber-500/15 border border-amber-500/25 text-amber-400 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-dungeon"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs text-slate-400 font-medium">Menara Ujian</div>
                <div class="text-lg sm:text-xl font-bold text-amber-300 font-mono">Floor {{ $user->exam_floor }}</div>
            </div>
        </div>

        <div class="glass-panel p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-ninja-orange/15 border border-ninja-orange/25 text-ninja-orange flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-fire-flame-curved"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs text-slate-400 font-medium">Progres Pity UR</div>
                <div class="text-lg sm:text-xl font-bold text-orange-300 font-mono">{{ $user->gacha_pity }} <span class="text-xs text-slate-500">/ 50</span></div>
            </div>
        </div>
    </div>

    <!-- Redeem Code Card -->
    <div class="glass-panel p-5 sm:p-6 border-amber-500/25 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-amber-500/15 border border-amber-500/30 text-amber-300 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div>
                <h2 class="font-title font-bold text-base text-white">Tukar Kode Redeem Hadiah</h2>
                <p class="text-xs text-slate-400">Masukkan kode event dari Game Master (contoh: <code class="text-amber-300 font-mono">NH2026</code>) untuk klaim Gold &amp; Silver.</p>
            </div>
        </div>

        <form action="{{ route('player.redeem') }}" method="POST" class="flex items-center gap-2 w-full md:w-auto">
            @csrf
            <input type="text" name="code" placeholder="Masukkan kode..." required class="input-ninja text-xs font-mono uppercase w-full md:w-48">
            <button type="submit" class="btn-ninja-gold text-xs py-2.5 px-4 whitespace-nowrap">
                <i class="fa-solid fa-gift"></i> Klaim
            </button>
        </form>
    </div>

    <!-- Feature Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('player.gacha') }}" class="glass-panel glass-card-hover p-6 group flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-ninja-orange/15 border border-ninja-orange/30 text-ninja-orange flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-torii-gate"></i>
                </div>
                <h3 class="font-title font-bold text-lg text-white mb-1.5 group-hover:text-ninja-orange transition-colors">
                    Ninja Hut &amp; Claw Crane
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed mb-5">
                    Rekrut Shinobi otentik dari Basic Capture, Advanced, Special 10-Combo, hingga Special Claw Crane dengan sistem jaminan UR 50x!
                </p>
            </div>
            <span class="text-xs font-bold text-ninja-orange inline-flex items-center gap-1.5">
                Buka Rekrutmen <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
            </span>
        </a>

        <a href="{{ route('player.combine') }}" class="glass-panel glass-card-hover p-6 group flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-purple-500/15 border border-purple-500/30 text-purple-400 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <h3 class="font-title font-bold text-lg text-white mb-1.5 group-hover:text-purple-300 transition-colors">
                    Altar Ninja Combine
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed mb-5">
                    Sintesis 3 hingga 5 ninja ber-grade sama untuk berevolusi naik tingkat hingga mencapai Shinobi Legendaris kelas UR.
                </p>
            </div>
            <span class="text-xs font-bold text-purple-400 inline-flex items-center gap-1.5">
                Mulai Sintesis <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
            </span>
        </a>

        <a href="{{ route('player.apk') }}" class="glass-panel glass-card-hover p-6 group flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-ninja-cyan/15 border border-ninja-cyan/30 text-ninja-cyan flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                </div>
                <h3 class="font-title font-bold text-lg text-white mb-1.5 group-hover:text-cyan-300 transition-colors">
                    Client APK Android &amp; PC
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed mb-5">
                    Unduh installer resmi APK Private Server yang telah terhubung otomatis ke domain utama untuk Android &amp; LDPlayer.
                </p>
            </div>
            <span class="text-xs font-bold text-ninja-cyan inline-flex items-center gap-1.5">
                Unduh Client APK <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
            </span>
        </a>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function dismissNotice(id) {
        const el = document.getElementById(id);
        if (el) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-8px)';
            setTimeout(() => el.remove(), 250);
        }
    }
</script>
@endpush
