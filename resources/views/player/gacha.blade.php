@extends('layouts.player')

@section('title', 'Gacha Ninja - Ninja Heroes')

@section('content')
@php
    $pct = min(100, round(($gachaInfo['pity']['current'] / 50) * 100));
@endphp
<div class="space-y-5 animate-fade-in">

    <!-- Header & Bar Jaminan UR Ringkas -->
    <div class="glass-panel p-5 border border-amber-500/35 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Gacha Rekrutmen Ninja</h1>
                <p class="text-xs text-slate-400">Setiap 50x tarikan Gold pasti mendapat <strong class="text-pink-300">1 Ninja Grade UR</strong>!</p>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-xs text-slate-400">Progres Jaminan UR:</span>
                <span class="text-lg font-mono font-black text-amber-300 ml-1">
                    <span id="pityCurrentNum">{{ $gachaInfo['pity']['current'] }}</span> / 50
                </span>
                <div class="text-[11px] text-slate-400">Kurang <strong id="pityRemainingCount" class="text-amber-300">{{ $gachaInfo['pity']['remaining'] }}</strong>x lagi</div>
            </div>
        </div>

        <div class="w-full h-2.5 bg-slate-950 rounded-full overflow-hidden">
            <div id="pityProgressBar" class="h-full rounded-full bg-gradient-to-r from-amber-400 via-ninja-orange to-pink-500 transition-all duration-500" style="width: {{ $pct }}%;"></div>
        </div>
    </div>

    <!-- Tab Pilihan Tempat Gacha -->
    <div class="flex justify-center">
        <div class="inline-flex p-1 rounded-xl bg-slate-950/70 border border-white/10 gap-1.5">
            <button id="btnTabHut" onclick="switchBanner('hut')" class="px-4 py-2 rounded-lg font-bold text-xs sm:text-sm transition-all flex items-center gap-2 bg-ninja-orange text-white">
                <i class="fa-solid fa-torii-gate"></i> Ninja Hut
            </button>
            <button id="btnTabCrane" onclick="switchBanner('crane')" class="px-4 py-2 rounded-lg font-bold text-xs sm:text-sm transition-all flex items-center gap-2 text-slate-400 hover:text-white">
                <i class="fa-solid fa-gamepad"></i> Mesin Capit (Khusus S – UR)
            </button>
        </div>
    </div>

    <!-- TAB 1: NINJA HUT -->
    <div id="bannerHutContainer" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Basic -->
        <div class="glass-panel p-5 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-500/20 text-blue-300">GRADE D – S</span>
                    <button type="button" onclick="openRatesModal('basic')" class="text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-circle-info"></i> Info Rate</button>
                </div>
                <h2 class="font-title font-bold text-lg text-white">Basic Capture (1x)</h2>
                <p class="text-xs text-slate-400">Gacha pakai Silver untuk mencari bahan Combine.</p>
            </div>
            <div class="space-y-2.5">
                <div class="text-sm font-mono font-bold text-slate-200"><i class="fa-solid fa-coins text-slate-400 mr-1"></i> 30.000 Silver</div>
                <button id="btn-basic" onclick="drawGacha('basic')" class="w-full btn-ninja-secondary py-2.5 text-xs">
                    Rekrut 1x
                </button>
            </div>
        </div>

        <!-- Advanced -->
        <div class="glass-panel p-5 flex flex-col justify-between space-y-4 border-cyan-500/30">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-500/20 text-cyan-300">GRADE B – UR (+1 PITY)</span>
                    <button type="button" onclick="openRatesModal('advanced')" class="text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-circle-info"></i> Info Rate</button>
                </div>
                <h2 class="font-title font-bold text-lg text-white">Advanced Capture (1x)</h2>
                <p class="text-xs text-slate-400">Peluang dapat Ninja S, SS, SSS hingga UR.</p>
            </div>
            <div class="space-y-2.5">
                <div class="text-sm font-mono font-bold text-amber-300"><i class="fa-solid fa-gem text-amber-400 mr-1"></i> 298 Gold</div>
                <button id="btn-advanced" onclick="drawGacha('advanced')" class="w-full btn-ninja-cyan py-2.5 text-xs">
                    Rekrut 1x
                </button>
            </div>
        </div>

        <!-- Special 10x -->
        <div class="glass-panel p-5 flex flex-col justify-between space-y-4 border-ninja-orange/50">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-ninja-orange/20 text-orange-300">PASTI A+ (+10 PITY)</span>
                    <button type="button" onclick="openRatesModal('special')" class="text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-circle-info"></i> Info Rate</button>
                </div>
                <h2 class="font-title font-bold text-lg text-white">Special 10x Combo</h2>
                <p class="text-xs text-slate-400">Langsung 10 ninja, minimal 1 pasti Grade A ke atas!</p>
            </div>
            <div class="space-y-2.5">
                <div class="text-sm font-mono font-bold text-amber-300"><i class="fa-solid fa-gem text-amber-400 mr-1"></i> 2.980 Gold</div>
                <button id="btn-special" onclick="drawGacha('special')" class="w-full btn-ninja-primary py-2.5 text-xs">
                    <i class="fa-solid fa-fire"></i> Rekrut 10x Sekaligus
                </button>
            </div>
        </div>
    </div>

    <!-- TAB 2: CLAW CRANE -->
    <div id="bannerCraneContainer" class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-3xl mx-auto hidden">
        <div class="glass-panel p-5 flex flex-col justify-between space-y-4 border-amber-500/35">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300">KHUSUS S – UR</span>
                    <button type="button" onclick="openRatesModal('crane')" class="text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-circle-info"></i> Info Rate</button>
                </div>
                <h2 class="font-title font-bold text-lg text-white">Capit Ninja Elit (1x)</h2>
                <p class="text-xs text-slate-400">100% berisi Ninja Grade S, SS, SSS, atau UR (tanpa ninja B/C/D).</p>
            </div>
            <div class="space-y-2.5">
                <div class="text-sm font-mono font-bold text-amber-300"><i class="fa-solid fa-gem text-amber-400 mr-1"></i> 298 Gold</div>
                <button id="btn-crane" onclick="drawGacha('crane')" class="w-full btn-ninja-cyan py-2.5 text-xs">
                    Capit 1x
                </button>
            </div>
        </div>

        <div class="glass-panel p-5 flex flex-col justify-between space-y-4 border-pink-500/45">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-pink-500/20 text-pink-300">10x ELIT S – UR</span>
                    <button type="button" onclick="openRatesModal('crane')" class="text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-circle-info"></i> Info Rate</button>
                </div>
                <h2 class="font-title font-bold text-lg text-white">Capit Ninja Elit (10x)</h2>
                <p class="text-xs text-slate-400">Langsung dapat 10 Ninja kelas S, SS, SSS, atau UR sekaligus!</p>
            </div>
            <div class="space-y-2.5">
                <div class="text-sm font-mono font-bold text-amber-300"><i class="fa-solid fa-gem text-amber-400 mr-1"></i> 2.980 Gold</div>
                <button id="btn-crane_10x" onclick="drawGacha('crane_10x')" class="w-full btn-ninja-gold py-2.5 text-xs">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Capit 10x Sekaligus
                </button>
            </div>
        </div>
    </div>

</div>

<!-- Modal Hasil 1x -->
<div id="singleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-sm w-full text-center border border-ninja-orange/50 space-y-3">
        <div id="singlePityNotice"></div>
        <div id="singleAvatarFrame" class="w-24 h-24 rounded-2xl mx-auto border-4 overflow-hidden bg-slate-950">
            <img id="singleAvatarImg" src="" alt="" class="w-full h-full object-cover">
        </div>
        <div>
            <span id="singleGradeBadge" class="inline-block px-2.5 py-0.5 rounded-full text-xs font-black uppercase mb-1"></span>
            <h2 id="singleNinjaName" class="font-title font-bold text-xl text-white"></h2>
            <p id="singleNinjaElement" class="text-xs text-cyan-300"></p>
        </div>
        <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-950/70 font-mono text-xs">
            <div class="flex justify-between"><span class="text-slate-400">ATK</span><span id="singleAtk" class="font-bold text-white"></span></div>
            <div class="flex justify-between"><span class="text-slate-400">DEF</span><span id="singleDef" class="font-bold text-white"></span></div>
            <div class="flex justify-between"><span class="text-slate-400">HP</span><span id="singleHp" class="font-bold text-white"></span></div>
            <div class="flex justify-between"><span class="text-slate-400">AGI</span><span id="singleSpeed" class="font-bold text-white"></span></div>
        </div>
        <button onclick="closeModal('singleModal')" class="w-full btn-ninja-primary py-2.5 text-xs">OK, Simpan</button>
    </div>
</div>

<!-- Modal Hasil 10x -->
<div id="multiModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm hidden overflow-y-auto">
    <div class="glass-panel p-6 max-w-3xl w-full border border-amber-500/40 my-auto space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-white/10">
            <h3 id="multiTitle" class="font-title font-bold text-base text-amber-300">Hasil 10x Gacha</h3>
            <button onclick="closeModal('multiModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="multiPityNotice"></div>
        <div id="multiGrid" class="grid grid-cols-2 sm:grid-cols-5 gap-3 max-h-[60vh] overflow-y-auto"></div>
        <div class="text-center pt-1">
            <button onclick="closeModal('multiModal')" class="btn-ninja-primary px-8 py-2.5 text-xs">Selesai</button>
        </div>
    </div>
</div>

<!-- Modal Info Rate -->
<div id="ratesModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-xl w-full max-h-[80vh] flex flex-col border border-white/15">
        <div class="flex items-center justify-between pb-3 border-b border-white/10 mb-3">
            <h3 id="ratesTitle" class="font-title font-bold text-base text-white">Daftar Peluang Gacha</h3>
            <button onclick="closeModal('ratesModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="ratesBody" class="flex-1 overflow-y-auto space-y-3 text-xs"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let globalGachaInfo = @json($gachaInfo);

    function switchBanner(type) {
        const hut = document.getElementById('bannerHutContainer');
        const crane = document.getElementById('bannerCraneContainer');
        const btnHut = document.getElementById('btnTabHut');
        const btnCrane = document.getElementById('btnTabCrane');
        const activeCls = 'px-4 py-2 rounded-lg font-bold text-xs sm:text-sm transition-all flex items-center gap-2 bg-ninja-orange text-white';
        const idleCls = 'px-4 py-2 rounded-lg font-bold text-xs sm:text-sm transition-all flex items-center gap-2 text-slate-400 hover:text-white';

        if (type === 'crane') {
            hut.classList.add('hidden');
            crane.classList.remove('hidden');
            btnCrane.className = activeCls;
            btnHut.className = idleCls;
        } else {
            crane.classList.add('hidden');
            hut.classList.remove('hidden');
            btnHut.className = activeCls;
            btnCrane.className = idleCls;
        }
    }

    async function drawGacha(hutType) {
        const btn = document.getElementById(`btn-${hutType}`);
        const originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Memproses...`;
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const res = await fetch("{{ route('player.gacha.draw') }}", {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": token, "Accept": "application/json" },
                body: JSON.stringify({ hut_type: hutType })
            });
            const json = await res.json();
            if (json.status === 'success') {
                const data = json.data;
                if (data.pity) {
                    document.getElementById('pityCurrentNum').textContent = data.pity.current;
                    document.getElementById('pityRemainingCount').textContent = data.pity.remaining;
                    document.getElementById('pityProgressBar').style.width = Math.min(100, Math.round((data.pity.current / 50) * 100)) + '%';
                }
                if (data.count > 1) showMultiModal(data.recruited_ninjas, data.pity, data.hut_type);
                else showSingleModal(data.recruited_ninja, data.pity);
            } else {
                alert(json.message);
            }
        } catch (e) {
            alert("Gagal gacha: " + e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
        }
    }

    function showSingleModal(ninja, pity) {
        const isPityUR = (ninja.grade === 'UR' && (ninja.is_pity || (pity && pity.triggered)));
        document.getElementById('singlePityNotice').innerHTML = isPityUR
            ? `<div class="p-2 rounded-lg bg-amber-500/20 border border-amber-400 text-amber-300 text-xs font-bold">JAMINAN UR 50x TERCAPAI!</div>`
            : '';
        document.getElementById('singleAvatarImg').src = `/images/ninja_heads/${ninja.xmlfile || 'mingren'}_h.png`;
        document.getElementById('singleAvatarFrame').style.borderColor = getGradeColor(ninja.grade);
        const badge = document.getElementById('singleGradeBadge');
        badge.className = `inline-block px-2.5 py-0.5 rounded-full text-xs font-black uppercase mb-1 badge-grade-${ninja.grade}`;
        badge.textContent = `GRADE ${ninja.grade}`;
        document.getElementById('singleNinjaName').textContent = ninja.name;
        document.getElementById('singleNinjaElement').textContent = ninja.element || 'Neutral';
        document.getElementById('singleAtk').textContent = Number(ninja.base_atk).toLocaleString();
        document.getElementById('singleDef').textContent = Number(ninja.base_def).toLocaleString();
        document.getElementById('singleHp').textContent = Number(ninja.base_hp).toLocaleString();
        document.getElementById('singleSpeed').textContent = Number(ninja.base_speed).toLocaleString();
        openModal('singleModal');
    }

    function showMultiModal(ninjas, pity, hutType) {
        document.getElementById('multiTitle').textContent = hutType === 'crane_10x' ? 'Hasil 10x Mesin Capit' : 'Hasil 10x Special Combo';
        const hasPity = (pity && pity.triggered) || ninjas.some(n => n.is_pity);
        document.getElementById('multiPityNotice').innerHTML = hasPity
            ? `<div class="p-2 rounded-lg bg-amber-500/20 border border-amber-400 text-amber-300 text-xs font-bold text-center">SELAMAT! JAMINAN NINJA UR DIDAPATKAN!</div>`
            : '';
        document.getElementById('multiGrid').innerHTML = ninjas.map(n => {
            const color = getGradeColor(n.grade);
            return `
                <div class="p-2.5 rounded-xl bg-slate-950/70 border flex flex-col items-center text-center" style="border-color:${color}66;">
                    <div class="w-12 h-12 rounded-xl border-2 bg-black overflow-hidden mb-1.5" style="border-color:${color};">
                        <img src="/images/ninja_heads/${n.xmlfile || 'mingren'}_h.png" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='/images/ninja_heads/mingren_h.png';">
                    </div>
                    <div class="font-bold text-white text-xs truncate w-full">${n.name}</div>
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold mt-1 badge-grade-${n.grade}">${n.grade}</span>
                </div>`;
        }).join('');
        openModal('multiModal');
    }

    function openRatesModal(hutType) {
        const map = {
            basic: { title: 'Basic Capture (Silver)', rows: [['D','55%'],['C','35%'],['B','8.5%'],['A','1.4%'],['S','0.1%']], grades: ['D','C','B','A','S'] },
            advanced: { title: 'Advanced Capture (Gold)', rows: [['B','55%'],['A','32%'],['S','9%'],['SS','3%'],['SSS','0.8%'],['UR','0.2%']], grades: ['B','A','S','SS','SSS','UR'] },
            special: { title: 'Special 10x Combo', rows: [['Slot 1–9','B s/d UR'],['Slot 10','100% Pasti A / S / SS / SSS / UR']], grades: ['A','S','SS','SSS','UR'] },
            crane: { title: 'Mesin Capit Elit', rows: [['S','88.4%'],['SS','9.0%'],['SSS','2.0%'],['UR','0.6%']], grades: ['S','SS','SSS','UR'] }
        };
        const cfg = map[hutType] || map.basic;
        document.getElementById('ratesTitle').textContent = cfg.title;
        let html = `<div class="grid grid-cols-2 gap-2">` + cfg.rows.map(r =>
            `<div class="p-2 rounded-lg bg-slate-950/70 border border-white/10 flex justify-between"><span>Grade <strong>${r[0]}</strong></span><span class="text-amber-300 font-mono font-bold">${r[1]}</span></div>`
        ).join('') + `</div>`;

        if (globalGachaInfo && globalGachaInfo.roster) {
            cfg.grades.forEach(g => {
                const list = globalGachaInfo.roster[g] || [];
                if (!list.length) return;
                html += `<div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="font-bold text-white mb-1">Grade ${g} (${list.length})</div>
                    <div class="flex flex-wrap gap-1">${list.map(n => `<span class="px-1.5 py-0.5 rounded bg-slate-950 text-[10px] text-slate-300">${n.name}</span>`).join('')}</div>
                </div>`;
            });
        }
        document.getElementById('ratesBody').innerHTML = html;
        openModal('ratesModal');
    }

    function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }
    function getGradeColor(g) {
        return ({UR:'#ec4899',SSS:'#f97316',SS:'#eab308',S:'#ef4444',A:'#8b5cf6',B:'#3b82f6',C:'#10b981',D:'#64748b'})[g] || '#94a3b8';
    }
</script>
@endpush
