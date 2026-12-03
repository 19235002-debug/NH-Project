<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RedeemCodeController extends Controller
{
    private function ensureTables(): void
    {
        if (!Schema::hasTable('redeem_codes')) {
            DB::statement("CREATE TABLE IF NOT EXISTS `redeem_codes` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `code` VARCHAR(32) NOT NULL UNIQUE,
                `reward_gold` INT NOT NULL DEFAULT 500,
                `reward_silver` INT NOT NULL DEFAULT 100000,
                `is_active` TINYINT NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!Schema::hasTable('redeem_claims')) {
            DB::statement("CREATE TABLE IF NOT EXISTS `redeem_claims` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `code` VARCHAR(32) NOT NULL,
                `claimed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_user_code` (`user_id`, `code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function index()
    {
        $this->ensureTables();

        $codes = DB::table('redeem_codes')
            ->leftJoin('redeem_claims', 'redeem_codes.code', '=', 'redeem_claims.code')
            ->select(
                'redeem_codes.*',
                DB::raw('COUNT(redeem_claims.id) as claims_count')
            )
            ->groupBy(
                'redeem_codes.id',
                'redeem_codes.code',
                'redeem_codes.reward_gold',
                'redeem_codes.reward_silver',
                'redeem_codes.is_active',
                'redeem_codes.created_at'
            )
            ->orderBy('redeem_codes.id', 'desc')
            ->get();

        return view('admin.redeem_codes', compact('codes'));
    }

    public function store(Request $request)
    {
        $this->ensureTables();

        $validated = $request->validate([
            'code' => 'required|string|max:32|alpha_dash',
            'reward_gold' => 'required|integer|min:0|max:10000000',
            'reward_silver' => 'required|integer|min:0|max:100000000',
            'is_active' => 'nullable|boolean',
        ]);

        $code = strtoupper(trim($validated['code']));
        if (DB::table('redeem_codes')->where('code', $code)->exists()) {
            return back()->with('error', "Kode redeem {$code} sudah terdaftar!");
        }

        DB::table('redeem_codes')->insert([
            'code' => $code,
            'reward_gold' => (int) $validated['reward_gold'],
            'reward_silver' => (int) $validated['reward_silver'],
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'created_at' => now(),
        ]);

        return back()->with('success', "Kode redeem {$code} berhasil dibuat!");
    }

    public function toggle(int $id)
    {
        $this->ensureTables();
        $row = DB::table('redeem_codes')->where('id', $id)->first();
        if ($row) {
            DB::table('redeem_codes')->where('id', $id)->update([
                'is_active' => $row->is_active ? 0 : 1,
            ]);
        }

        return back()->with('success', 'Status kode redeem diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureTables();
        $row = DB::table('redeem_codes')->where('id', $id)->first();
        if ($row) {
            DB::table('redeem_claims')->where('code', $row->code)->delete();
            DB::table('redeem_codes')->where('id', $id)->delete();
        }

        return back()->with('success', 'Kode redeem berhasil dihapus.');
    }
}

