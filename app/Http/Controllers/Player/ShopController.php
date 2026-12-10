<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\MasterNinja;
use App\Models\MasterJutsu;
use App\Models\PlayerNinja;
use App\Models\PlayerJutsu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public const NINJA_PRICES = [
        'UR' => 4800,
        'SSS' => 2500,
        'SS' => 1200,
        'S' => 450,
    ];

    public const JUTSU_PRICES = [
        'UR' => 1500,
        'SSS' => 1200,
        'SS' => 750,
        'S' => 300,
        'A' => 120,
    ];

    public const PACKS = [
        'stamina_100' => [
            'title' => 'Ramen Porsi Besar',
            'desc' => 'Langsung menambah +100 Stamina untuk lanjut misi & menara.',
            'cost_type' => 'silver',
            'cost' => 50000,
            'stamina' => 100,
            'silver' => 0,
            'icon' => 'fa-bowl-food text-orange-300',
        ],
        'stamina_200' => [
            'title' => 'Chakra Penuh Konoha',
            'desc' => 'Isi cepat +200 Stamina untuk grinding tanpa henti.',
            'cost_type' => 'gold',
            'cost' => 50,
            'stamina' => 200,
            'silver' => 0,
            'icon' => 'fa-bolt text-amber-300',
        ],
        'silver_1m' => [
            'title' => 'Peti Silver Desa',
            'desc' => 'Tukar Gold menjadi +1.000.000 Silver untuk upgrade level ninja.',
            'cost_type' => 'gold',
            'cost' => 150,
            'stamina' => 0,
            'silver' => 1000000,
            'icon' => 'fa-sack-dollar text-emerald-300',
        ],
    ];

    private function pickWeeklyItems($collection, int $count, string $salt)
    {
        $items = $collection->values()->all();
        if (count($items) <= $count) {
            return collect($items);
        }
        $weekSeed = crc32(date('o-W') . ':' . $salt);
        usort($items, function ($a, $b) use ($weekSeed) {
            $ha = crc32($weekSeed . ':' . $a->id);
            $hb = crc32($weekSeed . ':' . $b->id);
            return $ha <=> $hb;
        });
        return collect(array_slice($items, 0, $count));
    }

    private function getFeaturedNinjas()
    {
        $out = collect();
        foreach (['UR' => 3, 'SSS' => 3, 'SS' => 3, 'S' => 3] as $grade => $cnt) {
            $pool = MasterNinja::where('grade', $grade)->orderBy('id')->get();
            $picked = $this->pickWeeklyItems($pool, $cnt, 'ninja_' . $grade);
            foreach ($picked as $n) {
                $n->shop_price = self::NINJA_PRICES[$grade] ?? 1000;
                $out->push($n);
            }
        }
        return $out;
    }

    private function getFeaturedJutsus()
    {
        $out = collect();
        foreach (['UR' => 2, 'SSS' => 2, 'SS' => 3, 'S' => 3, 'A' => 2] as $grade => $cnt) {
            $pool = MasterJutsu::where('grade', $grade)->orderBy('id')->get();
            $picked = $this->pickWeeklyItems($pool, $cnt, 'jutsu_' . $grade);
            foreach ($picked as $j) {
                $j->shop_price = self::JUTSU_PRICES[$grade] ?? 300;
                $out->push($j);
            }
        }
        return $out;
    }

    public function index()
    {
        /** @var User $user */
        $user = Auth::user();
        $packs = self::PACKS;
        $featuredNinjas = $this->getFeaturedNinjas();
        $featuredJutsus = $this->getFeaturedJutsus();
        $ownedNinjaIds = PlayerNinja::where('user_id', $user->id)->pluck('ninja_id')->unique()->toArray();

        return view('player.shop', compact('user', 'packs', 'featuredNinjas', 'featuredJutsus', 'ownedNinjaIds'));
    }

    public function buyPack(Request $request, string $packKey)
    {
        if (!isset(self::PACKS[$packKey])) {
            return back()->with('error', 'Paket toko tidak ditemukan.');
        }

        /** @var User $user */
        $user = Auth::user();
        $pack = self::PACKS[$packKey];

        if ($pack['cost_type'] === 'gold') {
            if ($user->gold < $pack['cost']) {
                return back()->with('error', 'Gold kamu belum cukup untuk membeli ' . $pack['title'] . '.');
            }
        } else {
            if ($user->silver < $pack['cost']) {
                return back()->with('error', 'Silver kamu belum cukup untuk membeli ' . $pack['title'] . '.');
            }
        }

        DB::transaction(function () use ($user, $pack) {
            if ($pack['cost_type'] === 'gold') {
                $user->gold -= (int) $pack['cost'];
            } else {
                $user->silver -= (int) $pack['cost'];
            }
            $user->stamina += (int) $pack['stamina'];
            $user->silver += (int) $pack['silver'];
            $user->save();
        });

        return back()->with('success', "Berhasil membeli {$pack['title']}!");
    }

    public function buyNinja(Request $request, int $ninjaId)
    {
        /** @var User $user */
        $user = Auth::user();
        $featured = $this->getFeaturedNinjas()->firstWhere('id', $ninjaId);
        if (!$featured) {
            return back()->with('error', 'Ninja ini sedang tidak ada di etalase mingguan.');
        }

        $price = (int) (self::NINJA_PRICES[$featured->grade] ?? 4800);
        if ($user->gold < $price) {
            return back()->with('error', "Gold belum cukup! Butuh " . number_format($price) . " Gold untuk merekrut {$featured->name}.");
        }

        $starter = \App\Services\GameTableService::getRoleStarterSkills(
            (int) $featured->id,
            (int) ($featured->special_jutsu_id ?? 1007)
        );

        DB::transaction(function () use ($user, $featured, $price, $starter) {
            $user->gold -= $price;
            $user->save();

            PlayerNinja::create([
                'user_id' => $user->id,
                'ninja_id' => $featured->id,
                'level' => 1,
                'exp' => 0,
                'is_main' => 0,
                'deploy_slot' => 0,
                'slv' => 0,
                'star_pt' => 0,
                'qlv' => 0,
                'jutsu_slot_1' => $starter['ninjutsu'],
                'summon_jutsu_id' => $starter['summon'],
                'biju_jutsu_id' => $starter['biju'],
            ]);
        });

        return back()->with('success', "Selamat! [{$featured->grade}] {$featured->name} berhasil dibeli dan langsung masuk ke Koleksi Tim & APK!");
    }

    public function buyJutsu(Request $request, int $jutsuId)
    {
        /** @var User $user */
        $user = Auth::user();
        $featured = $this->getFeaturedJutsus()->firstWhere('id', $jutsuId);
        if (!$featured) {
            return back()->with('error', 'Jutsu ini sedang tidak ada di etalase mingguan.');
        }

        $price = (int) (self::JUTSU_PRICES[$featured->grade] ?? 500);
        if ($user->gold < $price) {
            return back()->with('error', "Gold belum cukup! Butuh " . number_format($price) . " Gold untuk membeli {$featured->name}.");
        }

        DB::transaction(function () use ($user, $featured, $price) {
            $user->gold -= $price;
            $user->save();

            $pj = PlayerJutsu::where('user_id', $user->id)->where('jutsu_id', $featured->id)->first();
            if ($pj) {
                $pj->quantity += 1;
                $pj->save();
            } else {
                PlayerJutsu::create([
                    'user_id' => $user->id,
                    'jutsu_id' => $featured->id,
                    'quantity' => 1,
                ]);
            }
        });

        return back()->with('success', "Gulungan Jutsu [{$featured->grade}] {$featured->name} berhasil dibeli! Pasang di menu Tim Ninja.");
    }
}

