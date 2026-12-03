@extends('layouts.player')

@section('title', 'NinjaCombine Altar - Ninja Heroes')

@section('content')
<div class="space-y-8 animate-fade-in">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-purple-500/15 border border-purple-500/30 text-[11px] font-bold text-purple-300 mb-2">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Evolusi Grade Shinobi
            </div>
            <h1 class="font-title font-bold text-2xl sm:text-3xl text-white tracking-tight">
                Altar Sintesis Ninja Combine
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Korbankan 3 hingga 5 Shinobi dengan <strong class="text-slate-200">Grade yang sama</strong> untuk berevolusi ke Grade lebih tinggi.
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs font-mono">
            <span class="px-3 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-slate-300">
                Bahan Tersedia: <strong class="text-white">{{ $candidates->count() }}</strong>
            </span>
        </div>
    </div>

    <!-- Synthesis Altar Panel -->
    <div class="glass-panel p-6 sm:p-8 border-purple-500/35 relative overflow-hidden">
        <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-96 h-56 rounded-full bg-purple-500/15 blur-3xl pointer-events-none"></div>

        <form id="combineForm" action="{{ route('player.combine.execute') }}" method="POST" class="relative z-10 max-w-3xl mx-auto">
            @csrf

            <!-- Top Altar Status -->
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">
                    Slot Altar Chakra (Pilih 3–5 Bahan)
                </span>
                <button type="button" id="btnResetSlots" onclick="resetAltar()" class="hidden text-xs font-bold text-rose-300 hover:text-rose-200 inline-flex items-center gap-1">
                    <i class="fa-solid fa-rotate-left text-[10px]"></i> Kosongkan Slot
                </button>
            </div>

            <!-- 5 Interactive Slots -->
            <div class="grid grid-cols-5 gap-2.5 sm:gap-4 mb-6">
                @for($i = 0; $i < 5; $i++)
                    <div id="slot-{{ $i }}" class="slot-box aspect-square rounded-2xl border-2 border-dashed border-white/15 bg-slate-950/60 flex flex-col items-center justify-center text-center p-2 relative transition-all">
                        <span class="w-8 h-8 rounded-xl bg-white/5 text-slate-500 flex items-center justify-center text-xs mb-1">
                            <i class="fa-solid fa-plus"></i>
                        </span>
                        <span class="text-[10px] text-slate-500 font-bold uppercase">Slot {{ $i + 1 }}</span>
                    </div>
                @endfor
            </div>

            <!-- Probability & Evolution Meter -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-950/75 border border-white/10 mb-6 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-400 font-medium">Peluang Keberhasilan Sintesis</div>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span id="chanceLabel" class="text-2xl font-bold font-mono text-purple-300">0%</span>
                            <span class="text-[11px] text-slate-500">3x = 60% · 4x = 80% · 5x = 100%</span>
                        </div>
                    </div>

                    <div class="sm:text-right">
                        <div class="text-xs text-slate-400 font-medium">Target Evolusi Hasil</div>
                        <div id="targetGradeLabel" class="text-base sm:text-lg font-bold font-mono text-amber-300 mt-0.5">
                            Pilih Shinobi Bahan
                        </div>
                    </div>
                </div>

                <!-- Live Meter Bar -->
                <div class="w-full h-2.5 rounded-full bg-white/[0.06] overflow-hidden">
                    <div id="chanceBar" class="h-full rounded-full bg-gradient-to-r from-purple-500 via-fuchsia-500 to-amber-400 transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>

            <div id="selectedInputsContainer"></div>

            <button type="submit" id="btnSubmitCombine" disabled class="w-full btn-ninja-primary py-3.5 font-bold text-sm disabled:opacity-40 disabled:pointer-events-none">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Jalankan Sintesis Combine
            </button>
        </form>
    </div>

    <!-- Candidate Roster with Grade Filter -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-title font-bold text-lg text-white flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-ninja-cyan"></i> Pilih Shinobi Bahan
            </h2>

            @if($candidates->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5" id="combineGradeFilters">
                    <button type="button" data-filter-grade="ALL" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-ninja-orange text-white transition-all">Semua</button>
                    @foreach(['SSS', 'SS', 'S', 'A', 'B', 'C', 'D'] as $g)
                        <button type="button" data-filter-grade="{{ $g }}" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-white/[0.04] border border-white/10 text-slate-400 hover:text-white transition-all">{{ $g }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if($candidates->isEmpty())
            <div class="glass-panel p-10 text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-white/5 border border-white/10 mx-auto flex items-center justify-center text-slate-500 text-lg">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <div class="text-sm font-bold text-white">Belum Ada Bahan Combine yang Memenuhi Syarat</div>
                <p class="text-xs text-slate-400 max-w-md mx-auto">
                    Shinobi yang sedang berada di Lineup Tempur atau Papan Deploy tidak dapat dikorbankan. Rekrut lebih banyak ninja di Ninja Hut!
                </p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-3">
                @foreach($candidates as $c)
                    @php $m = $c->master; @endphp
                    <button type="button"
                            onclick="toggleSelectNinja({{ $c->id }}, '{{ $m->grade }}', @js($m->name), '{{ $m->xmlfile }}')"
                            id="candidate-{{ $c->id }}"
                            data-grade="{{ $m->grade }}"
                            class="candidate-card glass-panel p-3 text-center cursor-pointer border border-white/10 hover:border-purple-400/60 transition-all relative select-none flex flex-col items-center">
                        <div class="w-12 h-12 rounded-xl ninja-frame-{{ $m->grade }} bg-slate-950 overflow-hidden mb-2">
                            <img src="{{ asset('images/ninja_heads/' . ($m->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt="{{ $m->name }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-extrabold badge-grade-{{ $m->grade }}">
                            GRADE {{ $m->grade }}
                        </span>
                        <div class="font-bold text-white text-xs truncate max-w-full mt-1">{{ $m->name }}</div>
                        <div class="text-[10px] text-slate-400 font-mono">Lv. {{ $c->level }}</div>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    let selectedNinjas = [];
    let selectedGrade = null;

    const nextGradeMap = {
        'D': 'GRADE C',
        'C': 'GRADE B',
        'B': 'GRADE A',
        'A': 'GRADE S',
        'S': 'GRADE SS',
        'SS': 'GRADE SSS',
        'SSS': 'GRADE UR'
    };

    function resetAltar() {
        selectedNinjas = [];
        selectedGrade = null;
        renderAltarSlots();
    }

    function toggleSelectNinja(id, grade, name, xmlfile) {
        const index = selectedNinjas.findIndex(n => n.id === id);

        if (index > -1) {
            selectedNinjas.splice(index, 1);
            if (selectedNinjas.length === 0) selectedGrade = null;
        } else {
            if (selectedNinjas.length >= 5) return;
            if (selectedGrade && selectedGrade !== grade) {
                alert(`Semua bahan harus memiliki Grade yang sama! Saat ini Anda memilih Grade ${selectedGrade}.`);
                return;
            }
            selectedGrade = grade;
            selectedNinjas.push({ id, grade, name, xmlfile });
        }

        renderAltarSlots();
    }

    function renderAltarSlots() {
        const inputsContainer = document.getElementById('selectedInputsContainer');
        const resetBtn = document.getElementById('btnResetSlots');
        inputsContainer.innerHTML = '';

        resetBtn.classList.toggle('hidden', selectedNinjas.length === 0);

        document.querySelectorAll('.candidate-card').forEach(el => {
            el.classList.remove('ring-2', 'ring-ninja-orange', 'bg-ninja-orange/15');
        });

        selectedNinjas.forEach(n => {
            const card = document.getElementById(`candidate-${n.id}`);
            if (card) card.classList.add('ring-2', 'ring-ninja-orange', 'bg-ninja-orange/15');
            inputsContainer.innerHTML += `<input type="hidden" name="ninja_ids[]" value="${n.id}">`;
        });

        for (let i = 0; i < 5; i++) {
            const slot = document.getElementById(`slot-${i}`);
            if (selectedNinjas[i]) {
                const item = selectedNinjas[i];
                slot.onclick = () => toggleSelectNinja(item.id, item.grade, item.name, item.xmlfile);
                slot.innerHTML = `
                    <div class="w-11 h-11 rounded-xl bg-slate-950 overflow-hidden ninja-frame-${item.grade} mb-1">
                        <img src="/images/ninja_heads/${item.xmlfile || 'mingren'}_h.png" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='/images/ninja_heads/mingren_h.png';">
                    </div>
                    <div class="text-[10px] font-bold text-white truncate max-w-full px-1">${item.name}</div>
                `;
                slot.className = "slot-box aspect-square rounded-2xl border-2 border-purple-400 bg-purple-500/15 flex flex-col items-center justify-center text-center p-2 relative cursor-pointer transition-all";
            } else {
                slot.onclick = null;
                slot.innerHTML = `
                    <span class="w-8 h-8 rounded-xl bg-white/5 text-slate-500 flex items-center justify-center text-xs mb-1">
                        <i class="fa-solid fa-plus"></i>
                    </span>
                    <span class="text-[10px] text-slate-500 font-bold uppercase">Slot ${i + 1}</span>
                `;
                slot.className = "slot-box aspect-square rounded-2xl border-2 border-dashed border-white/15 bg-slate-950/60 flex flex-col items-center justify-center text-center p-2 relative transition-all";
            }
        }

        const count = selectedNinjas.length;
        const chanceEl = document.getElementById('chanceLabel');
        const chanceBar = document.getElementById('chanceBar');
        const targetGradeEl = document.getElementById('targetGradeLabel');
        const submitBtn = document.getElementById('btnSubmitCombine');

        const pctMap = { 0: 0, 1: 20, 2: 40, 3: 60, 4: 80, 5: 100 };
        chanceBar.style.width = `${pctMap[count] || 0}%`;

        if (count >= 3) {
            const rates = { 3: '60%', 4: '80%', 5: '100% GARANSI!' };
            chanceEl.textContent = rates[count] || '0%';
            targetGradeEl.textContent = nextGradeMap[selectedGrade] || 'Shinobi Baru';
            submitBtn.disabled = false;
        } else {
            chanceEl.textContent = count > 0 ? `Pilih ${3 - count} lagi (${count}/3)` : '0%';
            targetGradeEl.textContent = selectedGrade ? nextGradeMap[selectedGrade] : 'Pilih Shinobi Bahan';
            submitBtn.disabled = true;
        }
    }

    document.querySelectorAll('#combineGradeFilters [data-filter-grade]').forEach(btn => {
        btn.addEventListener('click', () => {
            const g = btn.dataset.filterGrade;
            document.querySelectorAll('#combineGradeFilters [data-filter-grade]').forEach(b => {
                b.className = 'px-2.5 py-1 rounded-lg text-xs font-bold bg-white/[0.04] border border-white/10 text-slate-400 hover:text-white transition-all';
            });
            btn.className = 'px-2.5 py-1 rounded-lg text-xs font-bold bg-ninja-orange text-white transition-all';

            document.querySelectorAll('.candidate-card').forEach(card => {
                card.classList.toggle('hidden', g !== 'ALL' && card.dataset.grade !== g);
            });
        });
    });
</script>
@endpush
