<?php

namespace App\Http\Controllers;

use App\Models\ServerNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InfoController extends Controller
{
    public function news()
    {
        $notices = ServerNotice::where('is_active', 1)->orderByDesc('id')->paginate(10);
        return view('info.news', compact('notices'));
    }

    public function status()
    {
        $servers = collect();
        try {
            if (Schema::hasTable('game_servers')) {
                $servers = DB::table('game_servers')->orderBy('id')->get();
            }
        } catch (\Throwable $e) {
        }

        $totalPlayers = 0;
        try {
            $totalPlayers = (int) DB::table('users')->count();
        } catch (\Throwable $e) {
        }

        $otaVersion = null;
        $manifest = public_path('gamedata/manifest.json');
        if (is_file($manifest)) {
            $json = json_decode(@file_get_contents($manifest), true);
            $otaVersion = $json['version'] ?? null;
        }

        $latestNotice = null;
        try {
            $latestNotice = ServerNotice::where('is_active', 1)->orderByDesc('id')->first();
        } catch (\Throwable $e) {
        }

        return view('info.status', compact('servers', 'totalPlayers', 'otaVersion', 'latestNotice'));
    }

    public function faq()
    {
        return view('info.faq');
    }
}

