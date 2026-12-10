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
    public const CHECKIN_REWARDS = [
        1 => ['label' => '50K Silver', 'gold' => 0, 'silver' => 50000, 'stamina' => 0, 'icon' => 'fa-coins text-slate-300'],
        2 => ['label' => '+50 Stamina', 'gold' => 0, 'silver' => 0, 'stamina' => 50, 'icon' => 'fa-bolt text-amber-400'],
        3 => ['label' => '100 Gold', 'gold' => 100, 'silver' => 0, 'stamina' => 0, 'icon' => 'fa-gem text-amber-300'],
        4 => ['label' => '150K Silver', 'gold' => 0, 'silver' => 150000, 'stamina' => 0, 'icon' => 'fa-sack-dollar text-slate-200'],
        5 => ['label' => '200 Gold', 'gold' => 200, 'silver' => 0, 'stamina' => 0, 'icon' => 'fa-gem text-amber-300'],
        6 => ['label' => '+100 Stamina', 'gold' => 0, 'silver' => 100000, 'stamina' => 100, 'icon' => 'fa-bowl-food text-orange-300'],
        7 => ['label' => '500 Gold!', 'gold' => 500, 'silver' => 300000, 'stamina' => 0, 'icon' => 'fa-crown text-pink-400'],
    ];

    private function ensureCheckinColumns(): void
    {
        try {
            if (!Schema::hasColumn('users', 'checkin_streak')) {
                DB::statement('ALTER TABLE users ADD COLUMN checkin_streak INT DEFAULT 0');
            }
            if (!Schema::hasColumn('users', 'last_checkin_date')) {
                DB::statement('ALTER TABLE users ADD COLUMN last_checkin_date VARCHAR(16) NULL');
            }
        } catch (\Throwable $e) {
        }
    }

    private function getCheckinState(User $user): array
    {
        $this->ensureCheckinColumns();
        $row = DB::table('users')->where('id', $user->id)->first(['checkin_streak', 'last_checkin_date']);
        $streak = (int) ($row->checkin_streak ?? 0);
        $lastDate = (string) ($row->last_checkin_date ?? '');

        $today = now()->timezone('Asia/Jakarta')->format('Y-m-d');
        $yesterday = now()->timezone('Asia/Jakarta')->subDay()->format('Y-m-d');

        $claimedToday = ($lastDate === $today);
        if ($claimedToday) {
            $activeDay = $streak >= 1 && $streak <= 7 ? $streak : 1;
        } elseif ($lastDate === $yesterday && $streak >= 1 && $streak < 7) {
            $activeDay = $streak + 1;
        } else {
            $activeDay = 1;
        }

        return [
            'claimed_today' => $claimedToday,
            'active_day' => $activeDay,
            'completed_up_to' => $claimedToday ? $activeDay : ($activeDay - 1),
            'rewards' => self::CHECKIN_REWARDS,
        ];
    }

    public function index()
    {
        /** @var User $user */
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
        $checkin = $this->getCheckinState($user);

        return view('player.dashboard', compact(
            'user',
            'notice',
            'hasClaimedNotice',
            'totalNinjas',
            'highestGradeNinja',
            'deployedNinjas',
            'checkin'
        ));
    }

    public function dailyCheckin()
    {
        /** @var User $user */
        $user = Auth::user();
        $state = $this->getCheckinState($user);

        if ($state['claimed_today']) {
            return back()->with('info', 'Kamu sudah klaim hadiah Absen Harian hari ini. Kembali lagi besok!');
        }

        $day = (int) $state['active_day'];
        $reward = self::CHECKIN_REWARDS[$day] ?? self::CHECKIN_REWARDS[1];
        $today = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        DB::transaction(function () use ($user, $day, $reward, $today) {
            $user->gold += (int) $reward['gold'];
            $user->silver += (int) $reward['silver'];
            $user->stamina += (int) $reward['stamina'];
            $user->save();

            DB::table('users')->where('id', $user->id)->update([
                'checkin_streak' => $day,
                'last_checkin_date' => $today,
            ]);
        });

        $parts = [];
        if ($reward['gold'] > 0) $parts[] = '+' . number_format($reward['gold']) . ' Gold';
        if ($reward['silver'] > 0) $parts[] = '+' . number_format($reward['silver']) . ' Silver';
        if ($reward['stamina'] > 0) $parts[] = '+' . number_format($reward['stamina']) . ' Stamina';

        return back()->with('success', "Absen Hari ke-{$day} berhasil! Kamu mendapat " . implode(', ', $parts) . "!");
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

        return back()->with('success', "Selamat! Anda berhasil mengklaim +" . number_format($notice->reward_gold) . " Gold dari pengumuman server!");
    }

    public function claimRamen()
    {
        $user = Auth::user();
        $now = time();
        $cooldown = 4 * 3600;

        if (($now - (int) $user->last_ramen_claim) < $cooldown) {
            $remainingMins = ceil(($cooldown - ($now - (int) $user->last_ramen_claim)) / 60);
            return back()->with('error', "Ramen Ichiraku sedang disiapkan! Tunggu {$remainingMins} menit lagi.");
        }

        $user->stamina = min(200, $user->stamina + 50);
        $user->last_ramen_claim = $now;
        $user->save();

        return back()->with('success', 'Enak sekali! Kamu mendapat +50 Stamina dari Ramen Ichiraku!');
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

        /** @var User $user */
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password_hash) && $request->current_password !== $user->password_hash) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $plain = (string) $request->password;
        $user->password_hash = Hash::make($plain);
        $user->save();

        try {
            if (Schema::hasColumn('users', 'password_md5')) {
                DB::table('users')->where('id', $user->id)->update([
                    'password_md5' => md5($plain),
                    'password_lower_md5' => md5(strtolower($plain)),
                ]);
            }
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Password akun berhasil diperbarui! Berlaku langsung untuk Web & APK.');
    }
}
