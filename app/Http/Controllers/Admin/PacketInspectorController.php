<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApkIncomingLog;
use App\Services\PacketLogService;
use Illuminate\Http\Request;

class PacketInspectorController extends Controller
{
    public function index()
    {
        $retentionDays = PacketLogService::getRetentionDays();
        $prunedCount = PacketLogService::pruneOldLogs($retentionDays);

        $packets = ApkIncomingLog::orderBy('id', 'desc')->paginate(25);
        $totalPackets = ApkIncomingLog::count();

        return view('admin.inspector', compact('packets', 'totalPackets', 'retentionDays', 'prunedCount'));
    }

    public function updateRetention(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:0|max:90',
        ]);

        $days = PacketLogService::setRetentionDays((int) $request->input('days'));
        $pruned = $days > 0 ? PacketLogService::pruneOldLogs($days) : 0;

        $msg = $days > 0
            ? "Auto-hapus diatur ke {$days} hari ({$pruned} log lama dibersihkan)."
            : 'Auto-hapus otomatis dimatikan.';

        return back()->with('success', $msg);
    }

    public function pruneNow()
    {
        $days = PacketLogService::getRetentionDays();
        if ($days <= 0) {
            $days = 7;
        }
        $pruned = PacketLogService::pruneOldLogs($days);
        return back()->with('success', "Berhasil menghapus {$pruned} log paket yang lebih lama dari {$days} hari.");
    }

    public function clear()
    {
        ApkIncomingLog::truncate();
        return back()->with('success', 'Seluruh riwayat log paket APK berhasil dikosongkan.');
    }
}
