@extends('layouts.player')

@section('title', 'Combine Ninja - Ninja Heroes')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Gabung Ninja (Combine)</h1>
            <p class="text-xs text-slate-400">Gabungkan 3–5 ninja dengan Grade sama untuk naik ke Grade berikutnya (5 ninja = 100% berhasil).</p>
        </div>

        @if($candidates->isNotEmpty())
            <button type="button" onclick="autoFillCombine()" class="btn-ninja-cyan text-xs py-2 px-4 self-start sm:self-auto">
                <i class="fa-solid fa-bolt"></i> Isi Otomatis Ninja Sama
            </button>
        @endif
    </div>

    <!-- Kotak Combine Ringkas -->
    <div class="glass-panel p-5 sm:p-6 border-purple-500/35">
        <form id="combineForm" action="{{ route('player.combine.execute') }}" method="POST" class="max-w-2xl mx-auto space-y-4">
            @csrf

            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400 font-semibold">Pilih 3 sampai 5 Ninja Bahan:</span>
                <button type="button" id="btnResetSlots" onclick="resetAltar()" class="hidden text-rose-300 hover:underline font-bold">
                    Kosongkan Pilihan
                </button>
            </div>

            <div class="grid grid-cols-5 gap-2.5 sm:gap-3">
                @for($i = 0; $i < 5; $i++)
                    <div id="slot-{{ $i }}" class="slot-box aspect-square rounded-xl border-2 border-dashed border-white/15 bg-slate-950/60 flex flex-col items-center justify-center text-center p-1.5">
                        <i class="fa-solid fa-plus text-slate-600 text-xs mb-1"></i>
                        <span class="text-[10px] text-slate-500">Slot {{ $i + 1 }}</span>
                    </div>
                @endfor
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950/70 border border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div>
                    Peluang Berhasil: <strong id="chanceLabel" class="text-purple-300 font-mono text-base ml-1">0%</strong>
                </div>
                <div>
                    Hasil Naik Ke: <strong id="targetGradeLabel" class="text-amber-300 font-mono text-sm ml-1">-</strong>
                </div>
            </div>

            <div id="selectedInputsContainer"></div>

            <button type="submit" id="btnSubmitCombine" disabled class="w-full btn-ninja-primary py-3 text-sm disabled:opacity-40 disabled:pointer-events-none">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Gabungkan Sekarang
            </button>
        </form>
    </div>

    <!-- Daftar Bahan dengan Filter Grade -->
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-title font-bold text-base text-white">Ninja Cadangan ({{ $candidates->count() }})</h2>
            @if($candidates->isNotEmpty())
                <div class="flex flex-wrap gap-1" id="combineGradeFilters">
                    <button type="button" data-filter-grade="ALL" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-ninja-orange text-white">Semua</button>
                    @foreach(['D', 'C', 'B', 'A', 'S', 'SS', 'SSS'] as $g)
                        <button type="button" data-filter-grade="{{ $g }}" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-white/[0.04] text-slate-400 hover:text-white">{{ $g }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if($candidates->isEmpty())
            <div class="glass-panel p-8 text-center text-xs text-slate-400">
                Belum ada ninja cadangan untuk digabung. Ninja yang sedang dipakai bertarung aman dan tidak muncul di sini.
            </div>
        @else
            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 lg:grid-cols-8 gap-2.5">
                @foreach($candidates as $c)
                    @php $m = $c->master; @endphp
                    <button type="button"
                            onclick="toggleSelectNinja({{ $c->id }}, '{{ $m->grade }}', @js($m->name), '{{ $m->xmlfile }}')"
                            id="candidate-{{ $c->id }}"
                            data-id="{{ $c->id }}"
                            data-grade="{{ $m->grade }}"
                            data-name="{{ $m->name }}"
                            data-xml="{{ $m->xmlfile }}"
                            class="candidate-card glass-panel p-2.5 text-center border border-white/10 hover:border-purple-400/60 transition-all flex flex-col items-center">
                        <div class="w-11 h-11 rounded-xl ninja-frame-{{ $m->grade }} bg-slate-950 overflow-hidden mb-1.5">
                            <img src="{{ asset('images/ninja_heads/' . ($m->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt="{{ $m->name }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $m->grade }}">{{ $m->grade }}</span>
                        <div class="font-bold text-white text-[11px] truncate max-w-full mt-1">{{ $m->name }}</div>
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
    let activeFilterGrade = 'ALL';
    const nextGradeMap = { D:'GRADE C', C:'GRADE B', B:'GRADE A', A:'GRADE S', S:'GRADE SS', SS:'GRADE SSS', SSS:'GRADE UR' };

    function resetAltar() {
        selectedNinjas = [];
        selectedGrade = null;
        renderAltarSlots();
    }

    function autoFillCombine() {
        resetAltar();
        const cards = Array.from(document.querySelectorAll('.candidate-card')).filter(c => !c.classList.contains('hidden'));
        const byGrade = {};
        cards.forEach(c => {
            const g = c.dataset.grade;
            byGrade[g] = byGrade[g] || [];
            byGrade[g].push(c);
        });
        const order = activeFilterGrade !== 'ALL' ? [activeFilterGrade] : ['D', 'C', 'B', 'A', 'S', 'SS', 'SSS'];
        for (const g of order) {
            if ((byGrade[g] || []).length >= 3) {
                selectedGrade = g;
                byGrade[g].slice(0, 5).forEach(c => {
                    selectedNinjas.push({ id: parseInt(c.dataset.id, 10), grade: g, name: c.dataset.name, xmlfile: c.dataset.xml });
                });
                renderAltarSlots();
                return;
            }
        }
        alert('Minimal butuh 3 ninja cadangan dengan Grade yang sama untuk digabung.');
    }

    function toggleSelectNinja(id, grade, name, xmlfile) {
        const idx = selectedNinjas.findIndex(n => n.id === id);
        if (idx > -1) {
            selectedNinjas.splice(idx, 1);
            if (!selectedNinjas.length) selectedGrade = null;
        } else {
            if (selectedNinjas.length >= 5) return;
            if (selectedGrade && selectedGrade !== grade) {
                alert(`Pilih ninja dengan Grade yang sama (${selectedGrade}).`);
                return;
            }
            selectedGrade = grade;
            selectedNinjas.push({ id, grade, name, xmlfile });
        }
        renderAltarSlots();
    }

    function renderAltarSlots() {
        const inputs = document.getElementById('selectedInputsContainer');
        inputs.innerHTML = '';
        document.getElementById('btnResetSlots').classList.toggle('hidden', selectedNinjas.length === 0);

        document.querySelectorAll('.candidate-card').forEach(el => el.classList.remove('ring-2', 'ring-ninja-orange', 'bg-ninja-orange/15'));
        selectedNinjas.forEach(n => {
            document.getElementById(`candidate-${n.id}`)?.classList.add('ring-2', 'ring-ninja-orange', 'bg-ninja-orange/15');
            inputs.innerHTML += `<input type="hidden" name="ninja_ids[]" value="${n.id}">`;
        });

        for (let i = 0; i < 5; i++) {
            const slot = document.getElementById(`slot-${i}`);
            if (selectedNinjas[i]) {
                const item = selectedNinjas[i];
                slot.onclick = () => toggleSelectNinja(item.id, item.grade, item.name, item.xmlfile);
                slot.innerHTML = `
                    <div class="w-10 h-10 rounded-lg bg-slate-950 overflow-hidden ninja-frame-${item.grade} mb-1">
                        <img src="/images/ninja_heads/${item.xmlfile || 'mingren'}_h.png" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='/images/ninja_heads/mingren_h.png';">
                    </div>
                    <div class="text-[10px] font-bold text-white truncate max-w-full">${item.name}</div>`;
                slot.className = "slot-box aspect-square rounded-xl border-2 border-purple-400 bg-purple-500/15 flex flex-col items-center justify-center text-center p-1.5 cursor-pointer";
            } else {
                slot.onclick = null;
                slot.innerHTML = `<i class="fa-solid fa-plus text-slate-600 text-xs mb-1"></i><span class="text-[10px] text-slate-500">Slot ${i + 1}</span>`;
                slot.className = "slot-box aspect-square rounded-xl border-2 border-dashed border-white/15 bg-slate-950/60 flex flex-col items-center justify-center text-center p-1.5";
            }
        }

        const count = selectedNinjas.length;
        const rates = { 3: '60%', 4: '80%', 5: '100% PASTI' };
        document.getElementById('chanceLabel').textContent = count >= 3 ? rates[count] : (count > 0 ? `Pilih ${3 - count} lagi` : '0%');
        document.getElementById('targetGradeLabel').textContent = selectedGrade ? (nextGradeMap[selectedGrade] || '-') : '-';
        document.getElementById('btnSubmitCombine').disabled = count < 3;
    }

    document.querySelectorAll('#combineGradeFilters [data-filter-grade]').forEach(btn => {
        btn.addEventListener('click', () => {
            activeFilterGrade = btn.dataset.filterGrade;
            document.querySelectorAll('#combineGradeFilters [data-filter-grade]').forEach(b => {
                b.className = 'px-2.5 py-1 rounded-lg text-xs font-bold bg-white/[0.04] text-slate-400 hover:text-white';
            });
            btn.className = 'px-2.5 py-1 rounded-lg text-xs font-bold bg-ninja-orange text-white';
            document.querySelectorAll('.candidate-card').forEach(card => {
                card.classList.toggle('hidden', activeFilterGrade !== 'ALL' && card.dataset.grade !== activeFilterGrade);
            });
        });
    });
</script>
@endpush
