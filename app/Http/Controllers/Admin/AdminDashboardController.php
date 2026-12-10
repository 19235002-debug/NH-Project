<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\PlayerNinja;
use App\Models\ApkIncomingLog;
use App\Models\ServerNotice;
use App\Services\GameServerControlService;
use App\Services\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $admin = Auth::user();

        $stats = [
            'total_users' => User::count(),
            'total_banned' => User::where('is_banned', 1)->count(),
            'total_silver' => User::sum('silver'),
            'total_gold' => User::sum('gold'),
            'total_ninjas_owned' => PlayerNinja::count(),
            'total_packet_logs' => ApkIncomingLog::count(),
        ];

        $recentUsers = User::latest('id')->take(6)->get();
        $recentPackets = ApkIncomingLog::latest('id')->take(10)->get();
        $notices = ServerNotice::latest('id')->take(5)->get();

        $wsPort = GameServerControlService::getWsPort();
        $socketRunning = GameServerControlService::isRunning($wsPort);
        $maintenance = MaintenanceService::getState();

        $serverLogLines = [];
        $logPath = base_path('game_server.log');
        if (file_exists($logPath)) {
            $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                $serverLogLines = array_slice($lines, -40);
            }
        }

        return view('admin.dashboard', compact(
            'admin',
            'stats',
            'recentUsers',
            'recentPackets',
            'notices',
            'socketRunning',
            'wsPort',
            'maintenance',
            'serverLogLines'
        ));
    }

    public function toggleMaintenance(Request $request)
    {
        $request->validate([
            'enabled' => 'required|boolean',
            'message' => 'nullable|string|max:500',
        ]);

        $enabled = $request->boolean('enabled');
        $state = MaintenanceService::setState(
            $enabled,
            $request->input('message'),
            Auth::user()?->username
        );

        return back()->with(
            'success',
            $state['enabled']
                ? 'Mode Maintenance AKTIF! Web Pemain & Login APK sekarang menampilkan pesan maintenance.'
                : 'Mode Maintenance DIMATIKAN! Server & Web kembali normal untuk semua pemain.'
        );
    }

    public function controlGameServer(Request $request)
    {
        $action = $request->input('action', 'restart');

        if ($action === 'stop') {
            $stopped = GameServerControlService::stop();
            return back()->with(
                $stopped ? 'success' : 'error',
                $stopped ? 'Server Game WebSocket berhasil dimatikan.' : 'Gagal mematikan Server Game (mungkin sudah mati).'
            );
        }

        if ($action === 'start') {
            $res = GameServerControlService::start();
            return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
        }

        $res = GameServerControlService::restart();
        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
