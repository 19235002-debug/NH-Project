<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\ServerNotice;
use App\Models\NoticeClaim;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PlayerDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $user->load(['mainNinja.master', 'mainNinja.jutsu1', 'playerNinjas.master']);

        $notice = ServerNotice::where('is_active', 1)->latest('id')->first();
        $hasClaimedNotice = false;

        if ($notice && $notice->reward_gold > 0) {
            $hasClaimedNotice = NoticeClaim::where('notice_id', $notice->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        $totalNinjas = $user->playerNinjas->count();
        $highestGradeNinja = $user->playerNinjas
            ->sortByDesc(fn($pn) => $pn->master->quality ?? 0)
            ->first();

        $deployedNinjas = $user->deployedNinjas()->with(['master.specialJutsu', 'jutsu1'])->get();

        return view('player.dashboard', compact(
            'user', 
            'notice', 
            'hasClaimedNotice', 
            'totalNinjas', 
            'highestGradeNinja',
            'deployedNinjas'
        ));
    }

    public function claimNoticeGold(Request $request, int $id)
    {
        $user = Auth::user();
        $notice = ServerNotice::where('is_active', 1)->findOrFail($id);

        if ($notice->reward_gold <= 0) {
            return back()->with('error', 'Pengumuman ini tidak memiliki hadiah Gold.');
        }

        $alreadyClaimed = NoticeClaim::where('notice_id', $notice->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyClaimed) {
            return back()->with('error', 'Anda sudah mengambil hadiah dari pengumuman ini.');
        }

        DB::transaction(function () use ($user, $notice) {
            $user->increment('gold', $notice->reward_gold);
            NoticeClaim::create([
                'notice_id' => $notice->id,
                'user_id' => $user->id,
                'claimed_gold' => $notice->reward_gold,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "🎁 Selamat! Anda berhasil mengklaim +" . number_format($notice->reward_gold) . " Gold dari pengumuman server!");
    }

    public function claimRamen()
    {
        $user = Auth::user();
        $now = time();
        $cooldown = 4 * 3600; // 4 hours

        if (($now - $user->last_ramen_claim) < $cooldown) {
            $remainingMins = ceil(($cooldown - ($now - $user->last_ramen_claim)) / 60);
            return back()->with('error', "Ramen Ichiraku sedang disiapkan koki Teuchi! Tunggu {$remainingMins} menit lagi.");
        }

        $user->stamina = min(150, $user->stamina + 50);
        $user->last_ramen_claim = $now;
        $user->save();

        return back()->with('success', '🍜 Enak sekali! Anda menyantap semangkuk Ramen Ichiraku Spesial (+50 Stamina)!');
    }

    public function redeemCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:32',
        ]);

        if (!Schema::hasTable('redeem_codes') || !Schema::hasTable('redeem_claims')) {
            return back()->with('error', 'Sistem kode redeem belum tersedia.');
        }

        $codeStr = strtoupper(trim($request->input('code')));
        $user = Auth::user();

        $redeem = DB::table('redeem_codes')
            ->where('code', $codeStr)
            ->where('is_active', 1)
            ->first();

        if (!$redeem) {
            return back()->with('error', "Kode redeem '{$codeStr}' tidak valid atau sudah tidak aktif.");
        }

        $already = DB::table('redeem_claims')
            ->where('user_id', $user->id)
            ->where('code', $codeStr)
            ->exists();

        if ($already) {
            return back()->with('error', "Anda sudah pernah mengklaim kode '{$codeStr}'.");
        }

        DB::transaction(function () use ($user, $redeem, $codeStr) {
            $user->gold += (int) $redeem->reward_gold;
            $user->silver += (int) $redeem->reward_silver;
            $user->save();

            DB::table('redeem_claims')->insert([
                'user_id' => $user->id,
                'code' => $codeStr,
                'claimed_at' => now(),
            ]);
        });

        return back()->with('success', "Berhasil klaim kode {$codeStr}! +" . number_format($redeem->reward_gold) . " Gold & +" . number_format($redeem->reward_silver) . " Silver.");
    }

    public function leaderboard()
    {
        $topLevels = User::where('is_banned', 0)
            ->orderByDesc('level')
            ->orderByDesc('exp')
            ->limit(20)
            ->get(['id', 'username', 'level', 'vip_level', 'exam_floor']);

        $topExams = User::where('is_banned', 0)
            ->orderByDesc('exam_floor')
            ->orderByDesc('level')
            ->limit(20)
            ->get(['id', 'username', 'level', 'vip_level', 'exam_floor']);

        $topCollectors = User::where('is_banned', 0)
            ->withCount('playerNinjas')
            ->orderByDesc('player_ninjas_count')
            ->limit(20)
            ->get(['id', 'username', 'level', 'vip_level']);

        return view('player.leaderboard', compact('topLevels', 'topExams', 'topCollectors'));
    }

    public function profile()
    {
        $user = Auth::user();
        return view('player.profile', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:4|confirmed',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password_hash) && $request->current_password !== $user->password_hash) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->password_hash = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password akun berhasil diperbarui! Gunakan password baru saat login di Web & APK.');
    }
}
