@extends('layouts.player')

@section('title', 'Toko Konoha - Ninja Heroes')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Toko Penukaran Konoha</h1>
            <p class="text-xs text-slate-400">Beli paket Stamina, Silver, serta Ninja &amp; Jutsu pilihan mingguan langsung masuk ke akun game.</p>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <button type="button" id="shopTabBtn-ninjas" onclick="switchShopTab('ninjas')" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-ninja-orange text-white">
                <i class="fa-solid fa-user-ninja mr-1"></i> Ninja Pilihan
            </button>
            <button type="button" id="shopTabBtn-jutsus" onclick="switchShopTab('jutsus')" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10">
                <i class="fa-solid fa-scroll mr-1 text-cyan-300"></i> Gulungan Jutsu
            </button>
            <button type="button" id="shopTabBtn-packs" onclick="switchShopTab('packs')" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10">
                <i class="fa-solid fa-bolt mr-1 text-amber-300"></i> Stamina &amp; Silver
            </button>
        </div>
    </div>

    <!-- Paket Cepat Stamina & Silver (Selalu mudah dijangkau saat tab packs dipilih, atau ringkas) -->
    <div id="shopPanel-packs" class="grid grid-cols-1 md:grid-cols-3 gap-4 hidden">
        @foreach($packs as $key => $pk)
            <div class="glass-panel p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="w-11 h-11 rounded-xl bg-white/[0.06] flex items-center justify-center text-xl">
                        <i class="fa-solid {{ $pk['icon'] }}"></i>
                    </div>
                    <h2 class="font-title font-bold text-base text-white">{{ $pk['title'] }}</h2>
                    <p class="text-xs text-slate-400">{{ $pk['desc'] }}</p>
                </div>

                <form action="{{ route('player.shop.pack', $key) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full {{ $pk['cost_type'] === 'gold' ? 'btn-ninja-gold' : 'btn-ninja-secondary' }} py-2.5 text-xs">
                        Beli ({{ number_format($pk['cost']) }} {{ ucfirst($pk['cost_type']) }})
                    </button>
                </form>
            </div>
        @endforeach
    </div>

    <!-- Tab 1: Etalase Ninja Pilihan Mingguan -->
    <div id="shopPanel-ninjas" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach($featuredNinjas as $n)
            @php $alreadyOwned = in_array($n->id, $ownedNinjaIds); @endphp
            <div class="glass-panel p-4 flex flex-col justify-between space-y-3 border border-white/10 hover:border-amber-400/50 transition-all">
                <div class="space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="w-13 h-13 w-12 h-12 rounded-xl ninja-frame-{{ $n->grade }} bg-slate-950 overflow-hidden shrink-0">
                            <img src="{{ asset('images/ninja_heads/' . ($n->xmlfile ?? 'mingren') . '_h.png') }}"
                                 alt="{{ $n->name }}" class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='{{ asset('images/ninja_heads/mingren_h.png') }}';">
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $n->grade }}">{{ $n->grade }}</span>
                                @if($alreadyOwned)
                                    <span class="text-[10px] text-emerald-300 font-semibold">Sudah Punya</span>
                                @endif
                            </div>
                            <h3 class="font-bold text-sm text-white truncate mt-0.5">{{ $n->name }}</h3>
                            <div class="text-[11px] text-cyan-300">{{ $n->element ?: 'Neutral' }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-1 p-2 rounded-lg bg-slate-950/60 font-mono text-[11px]">
                        <div class="flex justify-between"><span class="text-slate-500">ATK</span><strong class="text-white">{{ number_format($n->base_atk) }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">HP</span><strong class="text-emerald-300">{{ number_format($n->base_hp) }}</strong></div>
                    </div>
                </div>

                <form action="{{ route('player.shop.ninja', $n->id) }}" method="POST" onsubmit="return confirm('Beli [{{ $n->grade }}] {{ $n->name }} seharga {{ number_format($n->shop_price) }} Gold?')">
                    @csrf
                    <button type="submit" class="w-full btn-ninja-gold py-2 text-xs">
                        <i class="fa-solid fa-gem"></i> {{ number_format($n->shop_price) }} Gold
                    </button>
                </form>
            </div>
        @endforeach
    </div>

    <!-- Tab 2: Etalase Gulungan Jutsu -->
    <div id="shopPanel-jutsus" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 hidden">
        @foreach($featuredJutsus as $j)
            <div class="glass-panel p-4 flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/skills/' . ($j->icon ?? 'skill_001') . '.png') }}"
                             alt="{{ $j->name }}" class="w-11 h-11 rounded-xl bg-slate-950 object-cover shrink-0"
                             onerror="this.onerror=null;this.src='{{ asset('images/skills/skill_001.png') }}';">
                        <div class="min-w-0">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold badge-grade-{{ $j->grade }}">{{ $j->grade }}</span>
                            <h3 class="font-bold text-sm text-white truncate mt-0.5">{{ $j->name }}</h3>
                            <div class="text-[11px] text-amber-300">{{ $j->category ?: 'Ninjutsu' }}</div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-300 line-clamp-2">{{ $j->description ?: 'Gulungan jurus spesial.' }}</p>
                </div>

                <form action="{{ route('player.shop.jutsu', $j->id) }}" method="POST" onsubmit="return confirm('Beli Jutsu [{{ $j->grade }}] {{ $j->name }} seharga {{ number_format($j->shop_price) }} Gold?')">
                    @csrf
                    <button type="submit" class="w-full btn-ninja-cyan py-2 text-xs">
                        <i class="fa-solid fa-gem"></i> {{ number_format($j->shop_price) }} Gold
                    </button>
                </form>
            </div>
        @endforeach
    </div>

</div>

@push('scripts')
<script>
function switchShopTab(tab) {
    ['ninjas', 'jutsus', 'packs'].forEach(t => {
        document.getElementById('shopPanel-' + t)?.classList.toggle('hidden', t !== tab);
        const btn = document.getElementById('shopTabBtn-' + t);
        if (btn) {
            btn.className = t === tab
                ? 'px-3.5 py-2 rounded-xl text-xs font-bold bg-ninja-orange text-white'
                : 'px-3.5 py-2 rounded-xl text-xs font-bold bg-white/[0.05] text-slate-300 hover:text-white border border-white/10';
        }
    });
}
</script>
@endpush
@endsection

