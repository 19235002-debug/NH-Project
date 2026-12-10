@extends('layouts.admin')

@section('title', 'Kelola Pemain - GM Panel')

@section('content')
<div class="space-y-5 animate-fade-in">

    <!-- Header, Pencarian & Tombol Buat Akun Baru -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Kelola Pemain</h1>
            <p class="text-xs text-slate-400">Edit Gold/VIP, reset password, kirim hadiah, atau cek &amp; hapus isi tas pemain.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.players') }}" method="GET" class="flex items-center gap-2">
                <div class="relative w-56 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500"></i>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari username..." class="input-ninja pl-9 py-2 text-xs">
                </div>
                @if($search)
                    <a href="{{ route('admin.players') }}" class="btn-ninja-secondary py-2 px-3 text-xs">Reset</a>
                @endif
            </form>

            <button type="button" onclick="openModal('createPlayerModal')" class="btn-ninja-gold py-2 px-3.5 text-xs">
                <i class="fa-solid fa-user-plus"></i> Buat Akun Baru
            </button>
        </div>
    </div>

    <!-- Tabel Pemain -->
    <div class="glass-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.04] text-slate-400 text-[11px] uppercase">
                        <th class="py-3 px-4">Pemain</th>
                        <th class="py-3 px-4">Level &amp; VIP</th>
                        <th class="py-3 px-4">Saldo</th>
                        <th class="py-3 px-4">Isi Tas</th>
                        <th class="py-3 px-4 text-right">Menu Aksi GM</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @forelse($players as $p)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-white flex items-center gap-1.5">
                                    <span>{{ $p->username }}</span>
                                    @if($p->isAdmin())
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500/20 text-amber-300">GM</span>
                                    @endif
                                    @if($p->is_banned)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500/20 text-rose-300">DIBLOKIR</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500">ID #{{ $p->id }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono">
                                <span class="text-white font-bold">Lv.{{ $p->level }}</span>
                                <span class="text-amber-300 ml-1">VIP {{ $p->vip_level }}</span>
                            </td>
                            <td class="py-3 px-4 font-mono">
                                <div class="text-amber-300 font-bold">{{ number_format($p->gold) }} Gold</div>
                                <div class="text-slate-400 text-[11px]">{{ number_format($p->silver) }} Silver</div>
                            </td>
                            <td class="py-3 px-4">
                                <button type="button"
                                        onclick="openBagModal({{ $p->id }}, @js($p->username))"
                                        class="px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-slate-200 font-semibold transition-all inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-box-open text-amber-300"></i>
                                    <span>{{ $p->player_ninjas_count }} Ninja · {{ $p->player_jutsus_count ?? 0 }} Jutsu</span>
                                </button>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <button type="button" onclick="openEditModal({{ json_encode($p) }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500/15 hover:bg-amber-400 text-amber-300 hover:text-slate-950 border border-amber-500/30 font-bold transition-all"
                                            title="Edit Saldo, VIP & Reset Password">
                                        <i class="fa-solid fa-pen"></i> Edit &amp; Password
                                    </button>
                                    <button type="button" onclick="openInjectModal({{ $p->id }}, @js($p->username))"
                                            class="px-2.5 py-1.5 rounded-lg bg-orange-500/15 hover:bg-orange-500 text-orange-300 hover:text-white border border-orange-500/30 font-bold transition-all">
                                        + Ninja
                                    </button>
                                    <button type="button" onclick="openInjectJutsuModal({{ $p->id }}, @js($p->username))"
                                            class="px-2.5 py-1.5 rounded-lg bg-cyan-500/15 hover:bg-cyan-400 text-cyan-300 hover:text-slate-950 border border-cyan-500/30 font-bold transition-all">
                                        + Jutsu
                                    </button>
                                    @if($p->id !== Auth::id())
                                        <form action="{{ route('admin.players.toggle-ban', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Ubah status blokir {{ $p->username }}?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg {{ $p->is_banned ? 'bg-emerald-500/20 text-emerald-300 hover:bg-emerald-400 hover:text-slate-950' : 'bg-rose-500/15 text-rose-300 hover:bg-rose-500 hover:text-white' }} font-bold transition-all">
                                                {{ $p->is_banned ? 'Buka Ban' : 'Ban' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 text-slate-500">Pemain tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($players->hasPages())
            <div class="p-4 border-t border-white/10">{{ $players->links() }}</div>
        @endif
    </div>
</div>

<!-- Modal 0: Buat Akun Pemain / GM Baru -->
<div id="createPlayerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-md w-full border border-amber-500/40 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <h3 class="font-title font-bold text-base text-white">Buat Akun Baru</h3>
            <button type="button" onclick="closeModal('createPlayerModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('admin.players.store') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Username *</label>
                    <input type="text" name="username" required minlength="3" placeholder="contoh: kakashi" class="input-ninja text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Password *</label>
                    <input type="text" name="password" required minlength="4" value="123456" class="input-ninja font-mono text-xs">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Modal Gold</label>
                    <input type="number" name="gold" value="500" min="0" class="input-ninja font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Modal Silver</label>
                    <input type="number" name="silver" value="50000" min="0" class="input-ninja font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">VIP Awal</label>
                    <input type="number" name="vip_level" value="0" min="0" max="12" class="input-ninja font-mono text-xs">
                </div>
            </div>

            <div>
                <label class="block text-slate-300 mb-1 font-semibold">Tipe Akun</label>
                <select name="role" class="input-ninja text-xs">
                    <option value="user">Pemain Biasa</option>
                    <option value="admin">Game Master (Admin)</option>
                </select>
            </div>

            <div class="pt-2 flex gap-2">
                <button type="button" onclick="closeModal('createPlayerModal')" class="flex-1 btn-ninja-secondary py-2.5 text-xs">Batal</button>
                <button type="submit" class="flex-1 btn-ninja-gold py-2.5 text-xs">Buat Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 1: Edit Data Pemain + Reset Password -->
<div id="editModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-md w-full border border-amber-500/40 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <h3 class="font-title font-bold text-base text-white">Edit Akun: <span id="editPlayerName" class="text-amber-300"></span></h3>
            <button type="button" onclick="closeModal('editModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="editForm" method="POST" class="space-y-3.5 text-xs">
            @csrf

            <!-- Tombol Isi Cepat -->
            <div class="flex flex-wrap gap-1.5 p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/25">
                <span class="text-[11px] text-amber-200 font-bold w-full mb-0.5">Isi Cepat:</span>
                <button type="button" onclick="addVal('editGold', 10000)" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-amber-400 hover:text-slate-950 text-amber-300 font-bold">+10.000 Gold</button>
                <button type="button" onclick="addVal('editSilver', 1000000)" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white hover:text-slate-950 text-slate-200 font-bold">+1 Juta Silver</button>
                <button type="button" onclick="document.getElementById('editVip').value = 12" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-cyan-400 hover:text-slate-950 text-cyan-300 font-bold">Set VIP 12</button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Gold</label>
                    <input type="number" id="editGold" name="gold" min="0" class="input-ninja font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Silver</label>
                    <input type="number" id="editSilver" name="silver" min="0" class="input-ninja font-mono text-xs">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Level (1-150)</label>
                    <input type="number" id="editLevel" name="level" min="1" max="150" class="input-ninja font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">VIP (0-12)</label>
                    <input type="number" id="editVip" name="vip_level" min="0" max="12" class="input-ninja font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-300 mb-1 font-semibold">Stamina</label>
                    <input type="number" id="editStamina" name="stamina" min="0" max="999" class="input-ninja font-mono text-xs">
                </div>
            </div>

            <div>
                <label class="block text-slate-300 mb-1 font-semibold">Hak Akses</label>
                <select id="editRole" name="role" class="input-ninja text-xs">
                    <option value="user">Pemain Biasa</option>
                    <option value="admin">Game Master (Admin)</option>
                </select>
            </div>

            <!-- Reset Password Langsung (Opsional) -->
            <div class="p-3 rounded-xl bg-slate-950/70 border border-white/10 space-y-1.5">
                <div class="flex items-center justify-between">
                    <label class="text-slate-200 font-bold"><i class="fa-solid fa-key text-cyan-300 mr-1"></i> Reset Password (Opsional)</label>
                    <button type="button" onclick="document.getElementById('editNewPassword').value='123456'" class="text-[11px] text-cyan-300 hover:underline">Isi "123456"</button>
                </div>
                <input type="text" id="editNewPassword" name="new_password" placeholder="Kosongkan jika tidak ingin ganti password" class="input-ninja font-mono text-xs">
            </div>

            <div class="pt-1 flex gap-2">
                <button type="button" onclick="closeModal('editModal')" class="flex-1 btn-ninja-secondary py-2.5 text-xs">Batal</button>
                <button type="submit" class="flex-1 btn-ninja-gold py-2.5 text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Kirim Ninja -->
<div id="injectModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-md w-full border border-orange-500/40 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <h3 class="font-title font-bold text-base text-white">Kirim Ninja ke <span id="injectPlayerName" class="text-orange-300"></span></h3>
            <button type="button" onclick="closeModal('injectModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="injectForm" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block text-slate-300 mb-1 font-semibold">Cari Nama Ninja</label>
                <input type="text" id="filterNinjaInput" placeholder="Ketik nama ninja (misal: Madara, Minato, UR)..." class="input-ninja text-xs mb-2">
                <select name="ninja_id" id="filterNinjaSelect" size="6" class="input-ninja text-xs h-36" required>
                    @foreach($masterNinjas as $mn)
                        <option value="{{ $mn->id }}">[{{ $mn->grade }}] {{ $mn->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-slate-300 font-semibold">Level Awal Ninja (1–150)</label>
                    <button type="button" onclick="document.getElementById('injectNinjaLv').value=150" class="text-[11px] text-amber-300 hover:underline">Set Max Lv.150</button>
                </div>
                <input type="number" name="level" id="injectNinjaLv" value="1" min="1" max="150" class="input-ninja font-mono text-xs">
            </div>

            <div class="pt-1 flex gap-2">
                <button type="button" onclick="closeModal('injectModal')" class="flex-1 btn-ninja-secondary py-2.5 text-xs">Batal</button>
                <button type="submit" class="flex-1 btn-ninja-primary py-2.5 text-xs">Kirim Ninja</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Kirim Jutsu -->
<div id="injectJutsuModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-md w-full border border-cyan-500/40 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <h3 class="font-title font-bold text-base text-white">Kirim Jutsu ke <span id="injectJutsuPlayerName" class="text-cyan-300"></span></h3>
            <button type="button" onclick="closeModal('injectJutsuModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="injectJutsuForm" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block text-slate-300 mb-1 font-semibold">Cari Nama Jutsu</label>
                <input type="text" id="filterJutsuInput" placeholder="Ketik nama jutsu..." class="input-ninja text-xs mb-2">
                <select name="jutsu_id" id="filterJutsuSelect" size="6" class="input-ninja text-xs h-40" required>
                    @foreach($masterJutsus as $mj)
                        <option value="{{ $mj->id }}">[{{ $mj->grade }}] {{ $mj->name }} ({{ $mj->category }})</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-1 flex gap-2">
                <button type="button" onclick="closeModal('injectJutsuModal')" class="flex-1 btn-ninja-secondary py-2.5 text-xs">Batal</button>
                <button type="submit" class="flex-1 btn-ninja-cyan py-2.5 text-xs">Kirim Jutsu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 4: Inspeksi & Kelola Isi Tas Pemain (Ubah Level / Hapus Ninja & Jutsu) -->
<div id="bagModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm hidden">
    <div class="glass-panel p-6 max-w-2xl w-full max-h-[88vh] flex flex-col border border-amber-500/40 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <div>
                <h3 class="font-title font-bold text-base text-white">Isi Tas Pemain: <span id="bagPlayerName" class="text-amber-300"></span></h3>
                <p class="text-[11px] text-slate-400">Ubah level ninja atau hapus item yang salah kirim secara instan.</p>
            </div>
            <button type="button" onclick="closeModal('bagModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" id="bagTabBtnNinjas" onclick="switchBagTab('ninjas')" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-ninja-orange text-white">
                Daftar Ninja (<span id="bagNinjaCount">0</span>)
            </button>
            <button type="button" id="bagTabBtnJutsus" onclick="switchBagTab('jutsus')" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white/5 text-slate-300">
                Daftar Jutsu (<span id="bagJutsuCount">0</span>)
            </button>
        </div>

        <div id="bagLoading" class="py-10 text-center text-xs text-slate-400 hidden">
            <i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat isi tas...
        </div>

        <div id="bagNinjasList" class="flex-1 overflow-y-auto space-y-2 pr-1 text-xs"></div>
        <div id="bagJutsusList" class="flex-1 overflow-y-auto space-y-2 pr-1 text-xs hidden"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function addVal(id, delta) {
        const el = document.getElementById(id);
        if (el) el.value = Math.max(0, (parseInt(el.value || '0', 10) || 0) + delta);
    }

    function openEditModal(player) {
        document.getElementById('editPlayerName').textContent = player.username;
        document.getElementById('editLevel').value = player.level;
        document.getElementById('editVip').value = player.vip_level;
        document.getElementById('editSilver').value = player.silver;
        document.getElementById('editGold').value = player.gold;
        document.getElementById('editStamina').value = player.stamina;
        document.getElementById('editRole').value = player.role;
        document.getElementById('editNewPassword').value = '';
        document.getElementById('editForm').action = `/admin/players/${player.id}/update`;
        openModal('editModal');
    }

    function openInjectModal(playerId, username) {
        document.getElementById('injectPlayerName').textContent = username;
        document.getElementById('injectForm').action = `/admin/players/${playerId}/add-ninja`;
        openModal('injectModal');
    }

    function openInjectJutsuModal(playerId, username) {
        document.getElementById('injectJutsuPlayerName').textContent = username;
        document.getElementById('injectJutsuForm').action = `/admin/players/${playerId}/add-jutsu`;
        openModal('injectJutsuModal');
    }

    function switchBagTab(tab) {
        const isN = tab === 'ninjas';
        document.getElementById('bagNinjasList').classList.toggle('hidden', !isN);
        document.getElementById('bagJutsusList').classList.toggle('hidden', isN);
        document.getElementById('bagTabBtnNinjas').className = isN ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-ninja-orange text-white' : 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white/5 text-slate-300';
        document.getElementById('bagTabBtnJutsus').className = !isN ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-cyan-400 text-slate-950' : 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white/5 text-slate-300';
    }

    async function openBagModal(playerId, username) {
        document.getElementById('bagPlayerName').textContent = username;
        document.getElementById('bagNinjasList').innerHTML = '';
        document.getElementById('bagJutsusList').innerHTML = '';
        document.getElementById('bagLoading').classList.remove('hidden');
        switchBagTab('ninjas');
        openModal('bagModal');

        try {
            const res = await fetch(`/admin/players/${playerId}/inventory`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            document.getElementById('bagLoading').classList.add('hidden');
            document.getElementById('bagNinjaCount').textContent = (data.ninjas || []).length;
            document.getElementById('bagJutsuCount').textContent = (data.jutsus || []).length;

            if (!(data.ninjas || []).length) {
                document.getElementById('bagNinjasList').innerHTML = '<div class="py-8 text-center text-slate-500">Belum punya ninja.</div>';
            } else {
                document.getElementById('bagNinjasList').innerHTML = data.ninjas.map(n => `
                    <div id="bag-ninja-${n.id}" class="p-2.5 rounded-xl bg-slate-950/70 border border-white/10 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img src="/images/ninja_heads/${n.xmlfile}_h.png" class="w-9 h-9 rounded-lg bg-black object-cover shrink-0" onerror="this.onerror=null;this.src='/images/ninja_heads/mingren_h.png';">
                            <div class="min-w-0">
                                <div class="font-bold text-white truncate">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] badge-grade-${n.grade} mr-1">${n.grade}</span>${n.name}
                                    ${n.is_main > 0 ? `<span class="ml-1 text-[10px] text-amber-300">(Slot ${n.is_main})</span>` : ''}
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono">ID #${n.id} · ★${n.slv}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] text-slate-400">Lv:</span>
                            <input type="number" id="bag-lv-${n.id}" value="${n.level}" min="1" max="150" class="w-16 bg-black/70 border border-white/15 rounded-lg px-2 py-1 text-xs font-mono text-white">
                            <button type="button" onclick="saveNinjaLv(${n.id})" class="px-2.5 py-1 rounded-lg bg-amber-500/20 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-bold">Simpan</button>
                            <button type="button" onclick="delBagNinja(${n.id})" class="px-2 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white" title="Hapus Ninja"><i class="fa-solid fa-trash-can"></i></button>
                        </div>
                    </div>
                `).join('');
            }

            if (!(data.jutsus || []).length) {
                document.getElementById('bagJutsusList').innerHTML = '<div class="py-8 text-center text-slate-500">Belum punya gulungan jutsu di tas.</div>';
            } else {
                document.getElementById('bagJutsusList').innerHTML = data.jutsus.map(j => `
                    <div id="bag-jutsu-${j.id}" class="p-2.5 rounded-xl bg-slate-950/70 border border-white/10 flex items-center justify-between gap-2">
                        <div>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-${j.grade} mr-1">${j.grade}</span>
                            <strong class="text-white">${j.name}</strong>
                            <span class="text-slate-400 ml-1">(${j.category} · x${j.quantity})</span>
                        </div>
                        <button type="button" onclick="delBagJutsu(${j.id})" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white text-xs font-bold">
                            <i class="fa-solid fa-trash-can"></i> Hapus
                        </button>
                    </div>
                `).join('');
            }
        } catch (e) {
            document.getElementById('bagLoading').textContent = 'Gagal memuat isi tas.';
        }
    }

    async function saveNinjaLv(ninjaId) {
        const lv = parseInt(document.getElementById(`bag-lv-${ninjaId}`)?.value || '1', 10);
        const res = await fetch(`/admin/players/ninja/${ninjaId}/level`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ level: lv })
        });
        if (res.ok) {
            const btn = document.querySelector(`#bag-ninja-${ninjaId} button`);
            if (btn) { const old = btn.textContent; btn.textContent = '✓ Tersimpan'; setTimeout(() => btn.textContent = old, 1200); }
        }
    }

    async function delBagNinja(ninjaId) {
        if (!confirm('Hapus ninja ini dari tas pemain?')) return;
        const res = await fetch(`/admin/players/ninja/${ninjaId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        if (res.ok) document.getElementById(`bag-ninja-${ninjaId}`)?.remove();
    }

    async function delBagJutsu(pjId) {
        if (!confirm('Hapus jutsu ini dari tas pemain?')) return;
        const res = await fetch(`/admin/players/jutsu/${pjId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        if (res.ok) document.getElementById(`bag-jutsu-${pjId}`)?.remove();
    }

    function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }

    function bindSelectFilter(inputId, selectId) {
        const inp = document.getElementById(inputId);
        const sel = document.getElementById(selectId);
        if (!inp || !sel) return;
        const allOpts = Array.from(sel.options).map(o => ({ value: o.value, text: o.text }));
        inp.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            sel.innerHTML = '';
            allOpts.filter(o => !q || o.text.toLowerCase().includes(q)).forEach((o, idx) => {
                sel.add(new Option(o.text, o.value, idx === 0, idx === 0));
            });
        });
    }
    document.addEventListener('DOMContentLoaded', function () {
        bindSelectFilter('filterNinjaInput', 'filterNinjaSelect');
        bindSelectFilter('filterJutsuInput', 'filterJutsuSelect');
    });
</script>
@endpush
