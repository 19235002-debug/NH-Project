@extends('layouts.player')

@section('title', 'Tim & Koleksi Ninja - Ninja Heroes')

@section('content')
@php
    /** @var \App\Models\User $user */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerNinja> $ninjas */
    $deployCount = collect($deploySlots)->filter()->count();
@endphp

<div class="space-y-5 pb-8 animate-fade-in">

    <!-- Header Ringkas + Total CP + Tombol Gacha -->
    <div class="glass-panel p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Tim &amp; Koleksi Ninja</h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Total Kekuatan Tim: <strong class="text-amber-300 font-mono text-sm">{{ number_format($totalTeamCp) }} CP</strong>
                @if(count($activeCombos) > 0)
                    · <span class="text-purple-300 font-semibold">{{ count($activeCombos) }} Combo Aktif</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($ninjas->isNotEmpty())
                <button type="button" onclick="postAction('{{ route('player.team.auto-best') }}')" class="btn-ninja-gold text-xs py-2 px-3.5" title="Otomatis pasang 3 ninja terkuat & aktifkan combo di Papan Deploy">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Pasang Tim Terkuat
                </button>
            @endif
            <button type="button" onclick="openGachaJutsuModal()" class="btn-ninja-cyan text-xs py-2 px-3.5">
                <i class="fa-solid fa-scroll"></i> Gacha Jutsu
            </button>
            <a href="{{ route('player.gacha') }}" class="btn-ninja-primary text-xs py-2 px-3.5">
                <i class="fa-solid fa-plus"></i> Gacha Ninja
            </a>
        </div>
    </div>

    <!-- 3 Tab Navigasi Halaman Tim (Fokus & Tidak Panjang ke Bawah) -->
    <div class="flex flex-wrap gap-2">
        <button type="button" id="tabBtn-main" onclick="switchTeamTab('main')" class="px-4 py-2 rounded-xl text-xs font-bold bg-ninja-orange text-white transition-all">
            <i class="fa-solid fa-shield-halved mr-1"></i> Tim Utama &amp; Koleksi ({{ $ninjas->count() }})
        </button>
        <button type="button" id="tabBtn-deploy" onclick="switchTeamTab('deploy')" class="px-4 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10 transition-all">
            <i class="fa-solid fa-table-cells mr-1 text-emerald-400"></i> Papan Deploy ({{ $deployCount }}/12)
        </button>
        <button type="button" id="tabBtn-combo" onclick="switchTeamTab('combo')" class="px-4 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10 transition-all">
            <i class="fa-solid fa-bolt mr-1 text-purple-400"></i> Bonus Combo ({{ count($activeCombos) }})
        </button>
    </div>

    <!-- TAB 1: TIM UTAMA (3 SLOT) & DAFTAR KOLEKSI NINJA -->
    <div id="tabPanel-main" class="space-y-6">

        <!-- 3 Slot Pertarungan Utama -->
        <div class="glass-panel p-5 border border-ninja-orange/35 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-white">3 Ninja Pertarungan Utama</h2>
                <span class="text-[11px] text-slate-400">Urutan maju: Slot 1 → Slot 2 → Slot 3</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                @foreach([1 => [$slot1, 'Slot 1 (Leader)', 'border-amber-500/60'], 2 => [$slot2, 'Slot 2', 'border-cyan-500/60'], 3 => [$slot3, 'Slot 3', 'border-purple-500/60']] as $slotIdx => [$ninja, $slotTitle, $borderCls])
                    <div class="p-4 rounded-xl bg-slate-950/60 border {{ $borderCls }} flex flex-col justify-between space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-200">{{ $slotTitle }}</span>
                            @if($ninja)
                                <span class="font-mono font-bold text-amber-300">{{ number_format($ninja->combat_power) }} CP</span>
                            @endif
                        </div>

                        @if($ninja && $ninja->master)
                            @php $m = $ninja->master; @endphp
                            <div class="flex items-center gap-3">
                                <div class="w-13 h-13 w-12 h-12 rounded-xl ninja-frame-{{ $m->grade }} bg-black overflow-hidden shrink-0">
                                    <img src="{{ asset('images/ninja_heads/' . ($m->xmlfile ?? 'mingren') . '_h.png') }}"
                                         alt="{{ $m->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $m->grade }}">{{ $m->grade }}</span>
                                        <span class="text-[11px] font-mono text-amber-300">Lv.{{ $ninja->level }}</span>
                                    </div>
                                    <div class="font-bold text-sm text-white truncate mt-0.5">{{ $m->name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">ATK {{ number_format($ninja->atk) }} · HP {{ number_format($ninja->hp) }}</div>
                                </div>
                            </div>

                            <form action="{{ route('player.team.remove-slot', $ninja->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-white/[0.05] hover:bg-rose-500/20 text-slate-300 hover:text-rose-300 text-xs font-semibold transition-colors">
                                    Lepas dari Slot {{ $slotIdx }}
                                </button>
                            </form>
                        @else
                            <div class="py-6 text-center text-xs text-slate-500 border border-dashed border-white/10 rounded-xl">
                                Kosong — pilih ninja di bawah
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Filter & Pencarian Koleksi Ninja -->
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-title font-bold text-base text-white">Semua Koleksi Ninja ({{ $ninjas->count() }})</h2>

                @if($ninjas->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="search" id="teamSearchInput" placeholder="Cari nama ninja..." class="input-ninja text-xs py-1.5 px-3 w-44">
                        <select id="teamGradeSelect" class="input-ninja text-xs py-1.5 px-3 w-32">
                            <option value="ALL">Semua Grade</option>
                            @foreach(['UR', 'SSS', 'SS', 'S', 'A', 'B', 'C', 'D'] as $g)
                                <option value="{{ $g }}">Grade {{ $g }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            @if($ninjas->isEmpty())
                <div class="glass-panel p-10 text-center space-y-3">
                    <p class="text-sm font-bold text-white">Belum punya Ninja</p>
                    <a href="{{ route('player.gacha') }}" class="btn-ninja-primary text-xs">Gacha Ninja Sekarang</a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" id="teamRosterGrid">
                    @foreach($ninjas as $n)
                        @php
                            $m = $n->master;
                            $combatSlot = (int) $n->is_main;
                            $deploySlot = (int) $n->deploy_slot;
                            $upgradeCost = $n->level * 1000;
                            $isMaxLevel = $n->level >= 150;
                            $isVip5Unlocked = $user->vip_level >= 3;
                            $equippedCount = collect([$n->jutsu1, $n->jutsu2, $n->jutsu3, $n->jutsu4, $n->jutsu5, $n->summonJutsu, $n->bijuJutsu])->filter()->count();
                        @endphp
                        <div class="team-ninja-card glass-panel p-4 flex flex-col justify-between space-y-3 border {{ $combatSlot > 0 ? 'border-amber-500/60' : ($deploySlot > 0 ? 'border-emerald-500/50' : 'border-white/10') }}"
                             data-name="{{ strtolower($m->name) }}"
                             data-grade="{{ $m->grade }}">

                            <!-- Baris Info Ninja -->
                            <div class="flex items-center gap-3">
                                <div class="w-13 h-13 w-12 h-12 rounded-xl ninja-frame-{{ $m->grade }} bg-black overflow-hidden shrink-0">
                                    <img src="{{ asset('images/ninja_heads/' . ($m->xmlfile ?? 'mingren') . '_h.png') }}"
                                         alt="{{ $m->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $m->grade }}">{{ $m->grade }}</span>
                                            @if($combatSlot > 0)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-400 text-slate-950">SLOT {{ $combatSlot }}</span>
                                            @elseif($deploySlot > 0)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-400 text-slate-950">DEPLOY D{{ $deploySlot }}</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] font-mono font-bold text-slate-300">{{ number_format($n->combat_power) }} CP</span>
                                    </div>
                                    <h3 class="font-bold text-sm text-white truncate mt-0.5">{{ $m->name }}</h3>
                                    <div class="text-[11px] font-mono text-slate-400">
                                        <span class="text-orange-300 font-bold">Lv.{{ $n->level }}</span> · ATK {{ number_format($n->atk) }} · HP {{ number_format($n->hp) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Cepat: Naik Level (+1 / +10 / Max) + Pasang ke Slot 1/2/3 -->
                            <div class="space-y-2">
                                @if($isMaxLevel)
                                    <div class="w-full py-1.5 px-3 rounded-xl text-xs font-semibold bg-white/[0.03] text-emerald-400 text-center border border-emerald-500/20">
                                        ✓ Level Maksimal (150)
                                    </div>
                                @else
                                    <div class="grid grid-cols-12 gap-1.5">
                                        <button type="button"
                                                onclick="postAction('{{ route('player.team.upgrade', $n->id) }}', '1')"
                                                class="col-span-6 py-1.5 px-2.5 rounded-xl text-[11px] font-semibold bg-white/[0.06] hover:bg-amber-500/20 text-white border border-white/10 flex items-center justify-between transition-all"
                                                title="Biaya: {{ number_format($upgradeCost) }} Silver">
                                            <span><i class="fa-solid fa-arrow-up text-amber-400"></i> +1 Lv</span>
                                            <span class="font-mono text-[10px] text-slate-300">{{ number_format($upgradeCost / 1000) }}K</span>
                                        </button>
                                        <button type="button"
                                                onclick="postAction('{{ route('player.team.upgrade', $n->id) }}', '10')"
                                                class="col-span-3 py-1.5 rounded-xl text-[11px] font-bold bg-amber-500/15 hover:bg-amber-400 text-amber-300 hover:text-slate-950 border border-amber-500/30 transition-all">
                                            +10 Lv
                                        </button>
                                        <button type="button"
                                                onclick="postAction('{{ route('player.team.upgrade', $n->id) }}', 'max')"
                                                class="col-span-3 py-1.5 rounded-xl text-[11px] font-bold bg-cyan-500/15 hover:bg-cyan-400 text-cyan-300 hover:text-slate-950 border border-cyan-500/30 transition-all">
                                            Max
                                        </button>
                                    </div>
                                @endif

                                <div class="grid grid-cols-3 gap-1.5">
                                    @foreach([1, 2, 3] as $sIdx)
                                        <button type="button"
                                                onclick="postAction('{{ route('player.team.assign-slot', [$n->id, $sIdx]) }}')"
                                                class="w-full py-1.5 rounded-lg text-[11px] font-bold transition-all border {{ $combatSlot === $sIdx ? 'bg-amber-400 text-slate-950 border-amber-300' : 'bg-white/[0.04] text-slate-300 border-white/10 hover:bg-white/10' }}">
                                            {{ $combatSlot === $sIdx ? '✓ Slot ' . $sIdx : 'Ke Slot ' . $sIdx }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Menu Lipat: Jutsu & Deploy (Hanya terbuka saat diklik agar kartu tetap rapi!) -->
                            <details class="rounded-xl bg-slate-950/60 border border-white/10 text-xs group">
                                <summary class="p-2.5 cursor-pointer list-none flex items-center justify-between font-semibold text-slate-300 hover:text-white">
                                    <span><i class="fa-solid fa-scroll text-cyan-300 mr-1"></i> Jutsu ({{ $equippedCount }}/7) &amp; Papan Deploy</span>
                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
                                </summary>

                                <div class="p-2.5 pt-2 border-t border-white/10 space-y-2.5">
                                    <!-- Slot Jutsu 1..4 -->
                                    <div class="grid grid-cols-2 gap-1.5">
                                        @foreach(['slot1' => [1, $n->jutsu1], 'slot2' => [2, $n->jutsu2], 'slot3' => [3, $n->jutsu3], 'slot4' => [4, $n->jutsu4]] as $sType => [$sNum, $j])
                                            <div class="p-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between gap-1 text-[10px]">
                                                <span class="truncate {{ $j ? 'text-white font-bold' : 'text-slate-500' }}">{{ $j ? $j->name : 'Jutsu ' . $sNum }}</span>
                                                @if($j)
                                                    <button type="button" onclick="postAction('{{ route('player.team.unequip-jutsu', [$n->id, $sType]) }}')" class="text-rose-400 hover:text-rose-300 px-1" title="Lepas"><i class="fa-solid fa-xmark"></i></button>
                                                @else
                                                    <button type="button" onclick="openEquipModal({{ $n->id }}, '{{ $sType }}', 'Slot {{ $sNum }}', @js($m->name))" class="text-amber-300 font-bold hover:underline">+Pasang</button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Slot 5 VIP + Summon + Bijuu -->
                                    <div class="grid grid-cols-3 gap-1.5">
                                        <div class="p-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between gap-1 text-[10px]">
                                            <span class="truncate {{ $n->jutsu5 ? 'text-amber-300 font-bold' : 'text-slate-500' }}">{{ $n->jutsu5 ? $n->jutsu5->name : ($isVip5Unlocked ? 'VIP 5' : 'VIP 3+') }}</span>
                                            @if($isVip5Unlocked)
                                                @if($n->jutsu5)
                                                    <button type="button" onclick="postAction('{{ route('player.team.unequip-jutsu', [$n->id, 'slot5']) }}')" class="text-rose-400"><i class="fa-solid fa-xmark"></i></button>
                                                @else
                                                    <button type="button" onclick="openEquipModal({{ $n->id }}, 'slot5', 'Slot 5 VIP', @js($m->name))" class="text-amber-300 font-bold">+</button>
                                                @endif
                                            @endif
                                        </div>

                                        <div class="p-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between gap-1 text-[10px]">
                                            <span class="truncate {{ $n->summonJutsu ? 'text-cyan-300 font-bold' : 'text-slate-500' }}">{{ $n->summonJutsu ? $n->summonJutsu->name : 'Summon' }}</span>
                                            @if($n->summonJutsu)
                                                <button type="button" onclick="postAction('{{ route('player.team.unequip-jutsu', [$n->id, 'summon']) }}')" class="text-rose-400"><i class="fa-solid fa-xmark"></i></button>
                                            @else
                                                <button type="button" onclick="openEquipModal({{ $n->id }}, 'summon', 'Slot Summon', @js($m->name))" class="text-cyan-300 font-bold">+</button>
                                            @endif
                                        </div>

                                        <div class="p-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between gap-1 text-[10px]">
                                            <span class="truncate {{ $n->bijuJutsu ? 'text-orange-300 font-bold' : 'text-slate-500' }}">{{ $n->bijuJutsu ? $n->bijuJutsu->name : 'Bijuu' }}</span>
                                            @if($n->bijuJutsu)
                                                <button type="button" onclick="postAction('{{ route('player.team.unequip-jutsu', [$n->id, 'biju']) }}')" class="text-rose-400"><i class="fa-solid fa-xmark"></i></button>
                                            @else
                                                <button type="button" onclick="openEquipModal({{ $n->id }}, 'biju', 'Slot Bijuu', @js($m->name))" class="text-orange-300 font-bold">+</button>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Pasang ke Papan Deploy D1..D12 -->
                                    <div class="flex items-center gap-1.5 pt-1 border-t border-white/5">
                                        <select id="depSel-{{ $n->id }}" class="flex-1 bg-black/70 border border-white/15 rounded-lg px-2 py-1 text-[11px] text-slate-200">
                                            @for($s = 1; $s <= 12; $s++)
                                                <option value="{{ $s }}" {{ $deploySlot === $s ? 'selected' : '' }}>Deploy Slot D{{ $s }}</option>
                                            @endfor
                                        </select>
                                        <button type="button"
                                                onclick="postAction('{{ url('player/team/' . $n->id . '/deploy') }}/' + document.getElementById('depSel-{{ $n->id }}').value)"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-400 text-emerald-300 hover:text-slate-950 text-[11px] font-bold">
                                            Deploy
                                        </button>
                                    </div>
                                </div>
                            </details>

                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 2: PAPAN DEPLOY 12 SLOT -->
    <div id="tabPanel-deploy" class="glass-panel p-5 border border-emerald-500/35 space-y-4 hidden">
        <div>
            <h2 class="font-title font-bold text-base text-white">Papan Deploy Pendukung ({{ $deployCount }}/12 Terisi)</h2>
            <p class="text-xs text-slate-400">Ninja yang dipasang di sini tidak ikut maju bertarung, tetapi mengaktifkan bonus kekuatan Combo tim.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            @for($dSlot = 1; $dSlot <= 12; $dSlot++)
                @php $dNinja = $deploySlots[$dSlot] ?? null; @endphp
                <div class="p-3 rounded-xl border text-center {{ $dNinja ? 'border-emerald-500/50 bg-emerald-500/10' : 'border-dashed border-white/10 bg-slate-950/50' }}">
                    <div class="text-[10px] font-mono font-bold text-slate-400 mb-1.5">SLOT D{{ $dSlot }}</div>
                    @if($dNinja && $dNinja->master)
                        @php $dm = $dNinja->master; @endphp
                        <div class="w-11 h-11 mx-auto rounded-xl ninja-frame-{{ $dm->grade }} bg-black overflow-hidden mb-1">
                            <img src="{{ asset('images/ninja_heads/' . ($dm->xmlfile ?? 'mingren') . '_h.png') }}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="font-bold text-xs text-white truncate">{{ $dm->name }}</div>
                        <form action="{{ route('player.team.remove-deploy', $dNinja->id) }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="w-full py-1 rounded-lg bg-rose-500/20 text-rose-300 text-[10px] font-bold hover:bg-rose-500 hover:text-white">Lepas</button>
                        </form>
                    @else
                        <div class="py-4 text-[11px] text-slate-500">Kosong</div>
                    @endif
                </div>
            @endfor
        </div>
    </div>

    <!-- TAB 3: BONUS COMBO SKILL -->
    <div id="tabPanel-combo" class="glass-panel p-5 border border-purple-500/35 space-y-5 hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/10">
            <div>
                <h2 class="font-title font-bold text-base text-white">Bonus Sinergi Combo ({{ count($activeCombos) }} Aktif)</h2>
                <p class="text-xs text-slate-400">Otomatis aktif jika pasangan ninja dipasang di Tim Utama atau Papan Deploy.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-mono">
                <span class="px-2.5 py-1 rounded-lg bg-white/[0.05] text-white">ATK <strong>+{{ $bonusStats['atk'] }}%</strong></span>
                <span class="px-2.5 py-1 rounded-lg bg-white/[0.05] text-white">DEF <strong>+{{ $bonusStats['def'] }}%</strong></span>
                <span class="px-2.5 py-1 rounded-lg bg-white/[0.05] text-white">HP <strong>+{{ $bonusStats['hp'] }}%</strong></span>
                <span class="px-2.5 py-1 rounded-lg bg-white/[0.05] text-white">AGI <strong>+{{ $bonusStats['speed'] }}%</strong></span>
            </div>
        </div>

        @if(count($activeCombos) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($activeCombos as $ac)
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/40 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-white">{{ $ac['combo']->name }}</span>
                            <span class="text-[10px] font-bold text-emerald-300">AKTIF</span>
                        </div>
                        <p class="text-xs text-slate-300">{{ $ac['combo']->description }}</p>
                        <div class="flex flex-wrap gap-1 pt-1">
                            @foreach($ac['roles'] as $rNinja)
                                <span class="px-2 py-0.5 rounded bg-black/40 text-[10px] text-amber-300">{{ $rNinja->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-6 text-center text-xs text-slate-400">Belum ada Combo yang aktif.</div>
        @endif

        @if(count($potentialCombos) > 0)
            <div class="pt-3 border-t border-white/10 space-y-2.5">
                <h3 class="text-xs font-bold uppercase text-slate-400">Combo yang Hampir Terkumpul</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 max-h-80 overflow-y-auto">
                    @foreach($potentialCombos as $pc)
                        <div class="p-3 rounded-xl bg-slate-950/60 border {{ $pc['has_all_in_roster'] ? 'border-emerald-500/40' : 'border-white/10' }} space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-white truncate">{{ $pc['combo']->name }}</span>
                                <span class="font-mono text-slate-400">{{ $pc['matched_count'] }}/{{ $pc['total_count'] }}</span>
                            </div>
                            @if($pc['has_all_in_roster'])
                                <div class="text-[10px] font-bold text-emerald-300">Semua ninja sudah dimiliki! Pasang ke Deploy untuk aktifkan.</div>
                            @endif
                            <p class="text-[11px] text-slate-400">{{ $pc['combo']->description }}</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($pc['roles'] as $rNinja)
                                    @php $owned = in_array($rNinja->id, $ownedMasterIds); @endphp
                                    <span class="px-1.5 py-0.5 rounded text-[10px] {{ $owned ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/5 text-slate-500' }}">
                                        {{ $rNinja->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

</div>

<!-- MODAL PASANG JUTSU -->
<div id="equipJutsuModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel w-full max-w-md border border-amber-500/40 p-5 max-h-[85vh] flex flex-col justify-between space-y-4">
        <div class="flex items-center justify-between pb-2.5 border-b border-white/10">
            <div>
                <h3 id="modalNinjaTitle" class="font-title font-bold text-base text-white">Pasang Jutsu</h3>
                <p id="modalSlotSubtitle" class="text-xs text-slate-400"></p>
            </div>
            <button type="button" onclick="closeEquipModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div id="modalJutsuList" class="space-y-2 overflow-y-auto max-h-[55vh]">
            @if($playerJutsus->isEmpty())
                <div class="p-6 text-center text-xs text-slate-400 space-y-3">
                    <p>Tas Jutsu masih kosong.</p>
                    <button type="button" onclick="closeEquipModal(); openGachaJutsuModal();" class="btn-ninja-primary text-xs py-2 px-4">Gacha Jutsu Sekarang</button>
                </div>
            @else
                @foreach($playerJutsus as $pj)
                    @php $jt = $pj->jutsu; @endphp
                    @if($jt)
                        <div class="p-2.5 rounded-xl bg-slate-950/70 border border-white/10 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ asset('images/skills/' . ($jt->icon ?? 'skill_001') . '.png') }}" class="w-9 h-9 rounded-lg bg-black object-cover shrink-0" onerror="this.onerror=null;this.src='{{ asset('images/skills/skill_001.png') }}';">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-white truncate"><span class="px-1 py-0.5 rounded text-[9px] badge-grade-{{ $jt->grade }} mr-1">{{ $jt->grade }}</span>{{ $jt->name }}</div>
                                    <div class="text-[10px] text-slate-400 truncate">{{ $jt->category }}</div>
                                </div>
                            </div>
                            <form id="modalEquipForm-{{ $jt->id }}" action="" method="POST" class="shrink-0">
                                @csrf
                                <input type="hidden" name="slot_type" id="modalInputSlotType-{{ $jt->id }}" value="">
                                <input type="hidden" name="jutsu_id" value="{{ $jt->id }}">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-bold">Pasang</button>
                            </form>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>
    </div>
</div>

<!-- MODAL GACHA JUTSU -->
<div id="gachaJutsuModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm hidden">
    <div class="glass-panel w-full max-w-xl border border-cyan-500/40 p-6 max-h-[90vh] overflow-y-auto space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <h3 class="font-title font-bold text-lg text-white">Gacha Jutsu, Summon &amp; Bijuu</h3>
            <button type="button" onclick="closeGachaJutsuModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="flex items-center justify-end gap-3 text-xs font-mono">
            <span class="text-slate-300"><span id="gachaSilverBal">{{ number_format($user->silver) }}</span> Silver</span>
            <span class="text-amber-300 font-bold"><span id="gachaGoldBal">{{ number_format($user->gold) }}</span> Gold</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-4 rounded-xl bg-slate-950/60 border border-white/10 space-y-2">
                <div class="text-xs font-bold text-white">Ninjutsu Dasar (D – S)</div>
                <button type="button" onclick="executeJutsuDraw('ninjutsu_silver')" class="w-full btn-ninja-secondary py-2 text-xs">Tarik (30.000 Silver)</button>
            </div>
            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                <div class="text-xs font-bold text-white">Ninjutsu Rahasia (B – UR)</div>
                <button type="button" onclick="executeJutsuDraw('ninjutsu_gold')" class="w-full btn-ninja-gold py-2 text-xs">Tarik (50 Gold)</button>
            </div>
            <div class="p-4 rounded-xl bg-cyan-500/10 border border-cyan-500/30 space-y-2">
                <div class="text-xs font-bold text-white">Summon Kuchiyose</div>
                <button type="button" onclick="executeJutsuDraw('summon')" class="w-full btn-ninja-cyan py-2 text-xs">Tarik (98 Gold)</button>
            </div>
            <div class="p-4 rounded-xl bg-orange-500/10 border border-orange-500/30 space-y-2">
                <div class="text-xs font-bold text-white">Chakra Bijuu</div>
                <button type="button" onclick="executeJutsuDraw('biju')" class="w-full btn-ninja-primary py-2 text-xs">Tarik (298 Gold)</button>
            </div>
        </div>

        <div id="gachaResultContainer" class="p-4 rounded-xl bg-slate-950 border border-emerald-500/40 text-center space-y-1.5 hidden">
            <img id="resJutsuIcon" src="" class="w-12 h-12 mx-auto rounded-xl bg-black object-cover">
            <div><span id="resJutsuGrade" class="px-1.5 py-0.5 rounded text-[10px] font-bold mr-1"></span><strong id="resJutsuName" class="text-sm text-white"></strong></div>
            <p id="resJutsuDesc" class="text-xs text-slate-400"></p>
        </div>
    </div>
</div>

<!-- Shared Hidden Action Form -->
<form id="sharedTeamPostForm" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="mode" id="sharedTeamModeInput" value="1">
</form>

<script>
    function postAction(url, mode) {
        const f = document.getElementById('sharedTeamPostForm');
        const m = document.getElementById('sharedTeamModeInput');
        if (m) m.value = mode || '1';
        if (f) { f.action = url; f.submit(); }
    }

    function switchTeamTab(tab) {
        ['main', 'deploy', 'combo'].forEach(t => {
            document.getElementById('tabPanel-' + t)?.classList.toggle('hidden', t !== tab);
            const btn = document.getElementById('tabBtn-' + t);
            if (btn) {
                btn.className = t === tab
                    ? 'px-4 py-2 rounded-xl text-xs font-bold bg-ninja-orange text-white transition-all'
                    : 'px-4 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10 transition-all';
            }
        });
    }

    function filterRoster() {
        const q = (document.getElementById('teamSearchInput')?.value || '').toLowerCase().trim();
        const g = document.getElementById('teamGradeSelect')?.value || 'ALL';
        document.querySelectorAll('.team-ninja-card').forEach(card => {
            const matchName = !q || (card.dataset.name || '').includes(q);
            const matchGrade = g === 'ALL' || card.dataset.grade === g;
            card.classList.toggle('hidden', !(matchName && matchGrade));
        });
    }
    document.getElementById('teamSearchInput')?.addEventListener('input', filterRoster);
    document.getElementById('teamGradeSelect')?.addEventListener('change', filterRoster);

    function openEquipModal(ninjaId, slotType, slotName, ninjaName) {
        document.getElementById('modalNinjaTitle').innerText = 'Pasang Jutsu: ' + ninjaName;
        document.getElementById('modalSlotSubtitle').innerText = slotName;
        document.querySelectorAll('[id^="modalEquipForm-"]').forEach(f => f.action = '{{ url("player/team") }}/' + ninjaId + '/equip-jutsu');
        document.querySelectorAll('[id^="modalInputSlotType-"]').forEach(i => i.value = slotType);
        document.getElementById('equipJutsuModal').classList.remove('hidden');
    }
    function closeEquipModal() { document.getElementById('equipJutsuModal').classList.add('hidden'); }
    function openGachaJutsuModal() { document.getElementById('gachaJutsuModal').classList.remove('hidden'); }
    function closeGachaJutsuModal() {
        document.getElementById('gachaJutsuModal').classList.add('hidden');
        document.getElementById('gachaResultContainer').classList.add('hidden');
    }

    async function executeJutsuDraw(type) {
        try {
            const res = await fetch('{{ route("player.gacha.draw-jutsu") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({ type: type })
            });
            const data = await res.json();
            if (data.status === 'success') {
                const jutsu = data.data.jutsu;
                const currency = data.data.user_currency;
                document.getElementById('gachaSilverBal').innerText = Number(currency.silver).toLocaleString();
                document.getElementById('gachaGoldBal').innerText = Number(currency.gold).toLocaleString();
                document.getElementById('resJutsuIcon').src = '{{ asset("images/skills") }}/' + jutsu.icon + '.png';
                document.getElementById('resJutsuIcon').onerror = function() { this.src = '{{ asset("images/skills/skill_001.png") }}'; };
                document.getElementById('resJutsuName').innerText = jutsu.name;
                document.getElementById('resJutsuGrade').innerText = jutsu.grade;
                document.getElementById('resJutsuGrade').className = 'px-1.5 py-0.5 rounded text-[10px] font-bold mr-1 badge-grade-' + jutsu.grade;
                document.getElementById('resJutsuDesc').innerText = jutsu.description || jutsu.category;
                document.getElementById('gachaResultContainer').classList.remove('hidden');
            } else {
                alert(data.message);
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan.');
        }
    }
</script>
@endsection
