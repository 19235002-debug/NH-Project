<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GameTableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GachaRateController extends Controller
{
    public function index()
    {
        GameTableService::ensureRatesTable();

        $pools = [
            'ninja_basic' => ['title' => 'Ninja Hut - Basic Capture (30.000 Silver)', 'category' => 'Ninja'],
            'ninja_advanced' => ['title' => 'Ninja Hut - Advanced Capture (298 Gold)', 'category' => 'Ninja'],
            'ninja_special_slot10' => ['title' => 'Ninja Hut - Special 10x Slot 10 Garansi A+', 'category' => 'Ninja'],
            'ninja_crane' => ['title' => 'Special Claw Crane (Gedung 17)', 'category' => 'Ninja'],
            'jutsu_silver' => ['title' => 'Sekolah Ninjutsu Dasar (30.000 Silver)', 'category' => 'Jutsu'],
            'jutsu_gold' => ['title' => 'Gulungan Jutsu Rahasia (50 Gold)', 'category' => 'Jutsu'],
            'jutsu_summon' => ['title' => 'Sekolah Kuchiyose / Summon (98 Gold)', 'category' => 'Jutsu'],
            'jutsu_biju' => ['title' => 'Altar Chakra Bijuu (298 Gold)', 'category' => 'Jutsu'],
        ];

        $rates = [];
        foreach ($pools as $key => $meta) {
            $rates[$key] = GameTableService::getRates($key);
        }

        return view('admin.gacha_rates', compact('pools', 'rates'));
    }

    public function update(Request $request, string $poolKey)
    {
        $defaults = GameTableService::defaultRates();
        if (!isset($defaults[$poolKey])) {
            return back()->with('error', 'Pool gacha tidak dikenali.');
        }

        $inputRates = $request->input('rates', []);
        $clean = [];
        foreach (array_keys($defaults[$poolKey]) as $grade) {
            $clean[$grade] = max(0.0, (float) ($inputRates[$grade] ?? 0));
        }

        if (array_sum($clean) <= 0) {
            return back()->with('error', 'Total persentase tidak boleh 0%.');
        }

        GameTableService::ensureRatesTable();
        DB::table('gacha_rates')->updateOrInsert(
            ['pool_key' => $poolKey],
            ['rates_json' => json_encode($clean)]
        );

        return back()->with('success', "Persentase drop rate untuk {$poolKey} berhasil diperbarui!");
    }

    public function reset(string $poolKey)
    {
        GameTableService::ensureRatesTable();
        DB::table('gacha_rates')->where('pool_key', $poolKey)->delete();

        return back()->with('success', "Drop rate {$poolKey} dikembalikan ke pengaturan otentik game.");
    }
}

