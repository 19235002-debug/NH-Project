@extends('layouts.player')

@section('title', 'Peringkat Pemain - Ninja Heroes')

@section('content')
<div class="space-y-5 animate-fade-in">

    <div>
        <h1 class="font-title font-bold text-xl sm:text-2xl text-white">Peringkat Top 20 Pemain</h1>
        <p class="text-xs text-slate-400">Pemain terbaik berdasarkan Level, Menara Ujian, dan Koleksi Ninja.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        @foreach([
            ['title' => 'Top Level', 'icon' => 'fa-ranking-star text-ninja-orange', 'rows' => $topLevels, 'fmt' => fn($r) => 'Lv.' . $r->level, 'valCls' => 'text-amber-300'],
            ['title' => 'Top Menara Ujian', 'icon' => 'fa-khanda text-cyan-300', 'rows' => $topExams, 'fmt' => fn($r) => 'Lt.' . $r->exam_floor, 'valCls' => 'text-cyan-300'],
            ['title' => 'Top Kolektor Ninja', 'icon' => 'fa-users text-pink-400', 'rows' => $topCollectors, 'fmt' => fn($r) => number_format($r->player_ninjas_count) . ' Ninja', 'valCls' => 'text-pink-300'],
        ] as $board)
            <section class="glass-panel p-4 sm:p-5 space-y-3">
                <h2 class="font-title font-bold text-base text-white flex items-center gap-2 pb-2.5 border-b border-white/[0.08]">
                    <i class="fa-solid {{ $board['icon'] }}"></i> {{ $board['title'] }}
                </h2>
                <div class="space-y-1.5">
                    @foreach($board['rows'] as $idx => $row)
                        <div class="p-2.5 rounded-xl bg-slate-950/60 border {{ $row->id === Auth::id() ? 'border-amber-400/60 bg-amber-500/10' : 'border-white/[0.05]' }} flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-lg flex items-center justify-center font-mono font-bold text-[11px] {{ $idx === 0 ? 'bg-amber-400 text-slate-950' : ($idx === 1 ? 'bg-slate-300 text-slate-950' : ($idx === 2 ? 'bg-orange-500 text-white' : 'bg-white/5 text-slate-400')) }}">
                                    {{ $idx + 1 }}
                                </span>
                                <span class="font-bold text-white truncate">{{ $row->username }}</span>
                            </div>
                            <span class="font-mono font-bold {{ $board['valCls'] }}">{{ $board['fmt']($row) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

</div>
@endsection
