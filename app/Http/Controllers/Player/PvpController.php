<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\MasterRoleGroup;
use App\Models\PlayerNinja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PvpController extends Controller
{
    private function ensureSchema(): void
    {
        try {
            if (!Schema::hasColumn('users', 'arena_points')) {
                DB::statement('ALTER TABLE users ADD COLUMN arena_points INT DEFAULT 0');
            }
            DB::statement("CREATE TABLE IF NOT EXISTS `pvp_matches` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `attacker_id` INT NOT NULL,
                `defender_id` INT NOT NULL,
                `winner_id` INT NOT NULL,
                `points_delta` INT NOT NULL DEFAULT 0,
                `reward_gold` INT NOT NULL DEFAULT 0,
                `reward_silver` INT NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_pvp_atk` (`attacker_id`),
                KEY `idx_pvp_def` (`defender_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
        }
    }

    private function buildTeamProfile(User $u): array
    {
        $ninjas = PlayerNinja::with(['master.specialJutsu', 'jutsu1'])
            ->where('user_id', $u->id)
            ->get();

        $combat = $ninjas->whereIn('is_main', [1, 2, 3])->sortBy('is_main')->values();
        if ($combat->isEmpty() && $ninjas->isNotEmpty()) {
            $combat = $ninjas->sortByDesc(fn($n) => $n->combat_power)->take(3)->values();
        }

        $activeMasterIds = $ninjas
            ->filter(fn($n) => in_array((int) $n->is_main, [1, 2, 3], true) || (int) $n->deploy_slot > 0)
            ->pluck('ninja_id')
            ->unique()
            ->toArray();

        $bonus = ['atk' => 0, 'def' => 0, 'hp' => 0, 'speed' => 0];
        if (!empty($activeMasterIds)) {
            foreach (MasterRoleGroup::all() as $combo) {
                $reqs = $combo->role_ids;
                if (!empty($reqs) && count(array_intersect($reqs, $activeMasterIds)) === count($reqs)) {
                    $st = $combo->parsed_stats;
                    $bonus['atk'] += $st['atk'];
                    $bonus['def'] += $st['def'];
                    $bonus['hp'] += $st['hp'];
                    $bonus['speed'] += $st['speed'];
                }
            }
        }

        $baseCp = $combat->sum(fn($n) => $n->combat_power);
        $mult = 1.0 + (($bonus['atk'] + $bonus['def'] + $bonus['hp'] + $bonus['speed']) * 0.01);

        return [
            'user' => $u,
            'combat' => $combat,
            'bonus' => $bonus,
            'team_cp' => (int) ($baseCp * $mult),
        ];
    }

    public function index()
    {
        $this->ensureSchema();
        /** @var User $user */
        $user = Auth::user();
        $myProfile = $this->buildTeamProfile($user);
        $myPoints = (int) (DB::table('users')->where('id', $user->id)->value('arena_points') ?? 0);

        $opponentsRaw = User::where('id', '!=', $user->id)
            ->where('is_banned', 0)
            ->whereHas('playerNinjas')
            ->orderByDesc('arena_points')
            ->orderByDesc('level')
            ->limit(18)
            ->get();

        $opponents = $opponentsRaw->map(function (User $opp) {
            $prof = $this->buildTeamProfile($opp);
            $prof['arena_points'] = (int) ($opp->arena_points ?? 0);
            return $prof;
        })->filter(fn($p) => $p['combat']->isNotEmpty())->values();

        $topArena = User::where('is_banned', 0)
            ->orderByDesc('arena_points')
            ->orderByDesc('level')
            ->limit(10)
            ->get(['id', 'username', 'level', 'arena_points']);

        $recentMatches = DB::table('pvp_matches as pm')
            ->join('users as atk', 'atk.id', '=', 'pm.attacker_id')
            ->join('users as def', 'def.id', '=', 'pm.defender_id')
            ->where(function ($q) use ($user) {
                $q->where('pm.attacker_id', $user->id)
                  ->orWhere('pm.defender_id', $user->id);
            })
            ->orderByDesc('pm.id')
            ->limit(10)
            ->get([
                'pm.*',
                'atk.username as attacker_name',
                'def.username as defender_name',
            ]);

        return view('player.pvp', compact('user', 'myProfile', 'myPoints', 'opponents', 'topArena', 'recentMatches'));
    }

    public function challenge(Request $request, int $opponentId)
    {
        $this->ensureSchema();
        /** @var User $user */
        $user = Auth::user();

        if ($opponentId === $user->id) {
            return back()->with('error', 'Tidak bisa menantang diri sendiri!');
        }

        if ($user->stamina < 5) {
            return back()->with('error', 'Stamina tidak cukup! Butuh 5 Stamina untuk bertarung di PvP Arena.');
        }

        $opponent = User::where('is_banned', 0)->findOrFail($opponentId);
        $myProf = $this->buildTeamProfile($user);
        $oppProf = $this->buildTeamProfile($opponent);

        if ($myProf['combat']->isEmpty()) {
            return back()->with('error', 'Pasang minimal 1 Ninja di halaman Tim Ninja terlebih dahulu!');
        }
        if ($oppProf['combat']->isEmpty()) {
            return back()->with('error', 'Lawan belum memiliki formasi Ninja aktif.');
        }

        // Simulate 3v3 Tag Team battle using authentic stats + combo buff multipliers
        $atkTeam = $myProf['combat']->values();
        $defTeam = $oppProf['combat']->values();
        $atkMult = $myProf['bonus'];
        $defMult = $oppProf['bonus'];

        $scaleStat = fn($val, $pct) => (int) max(1, round($val * (1 + ($pct * 0.01))));

        $aIdx = 0;
        $dIdx = 0;
        $aCur = $atkTeam[$aIdx];
        $dCur = $defTeam[$dIdx];
        $aHp = $scaleStat($aCur->hp, $atkMult['hp']);
        $dHp = $scaleStat($dCur->hp, $defMult['hp']);

        $logs = [[
            'round' => 0,
            'actions' => [
                "Duel dimulai: {$user->username} ({$atkTeam->count()} Ninja, " . number_format($myProf['team_cp']) . " CP) vs {$opponent->username} ({$defTeam->count()} Ninja, " . number_format($oppProf['team_cp']) . " CP)!"
            ]
        ]];

        $round = 1;
        $playerWon = false;

        while ($round <= 30 && $aIdx < $atkTeam->count() && $dIdx < $defTeam->count()) {
            $roundActions = [];
            $aName = $aCur->master->name ?? 'Shinobi';
            $dName = $dCur->master->name ?? 'Shinobi';

            $aAtk = $scaleStat($aCur->atk, $atkMult['atk']);
            $aDef = $scaleStat($aCur->def, $atkMult['def']);
            $aSpd = $scaleStat($aCur->speed, $atkMult['speed']);

            $dAtk = $scaleStat($dCur->atk, $defMult['atk']);
            $dDef = $scaleStat($dCur->def, $defMult['def']);
            $dSpd = $scaleStat($dCur->speed, $defMult['speed']);

            $aFirst = $aSpd >= $dSpd;

            for ($turn = 0; $turn < 2; $turn++) {
                $isAttackerTurn = ($turn === 0) ? $aFirst : !$aFirst;

                if ($isAttackerTurn) {
                    $jutsu = $aCur->jutsu1 ?? $aCur->master?->specialJutsu;
                    $isSkill = $jutsu && mt_rand(1, 100) <= 35;
                    $dmg = max(20, (int) (($aAtk * ($isSkill ? 1.85 : 1.35)) - ($dDef * 0.42)) + mt_rand(-10, 15));
                    $dHp = max(0, $dHp - $dmg);
                    $move = $isSkill ? "jurus {$jutsu->name}" : 'serangan cepat';
                    $roundActions[] = "[{$user->username}] {$aName} memakai {$move} -> {$dmg} DMG ke {$dName} (Sisa HP: {$dHp})";

                    if ($dHp <= 0) {
                        $roundActions[] = "{$dName} milik {$opponent->username} tumbang!";
                        $dIdx++;
                        if ($dIdx < $defTeam->count()) {
                            $dCur = $defTeam[$dIdx];
                            $dHp = $scaleStat($dCur->hp, $defMult['hp']);
                            $roundActions[] = "{$opponent->username} mengirim {$dCur->master->name}!";
                        } else {
                            $playerWon = true;
                        }
                        break;
                    }
                } else {
                    $jutsu = $dCur->jutsu1 ?? $dCur->master?->specialJutsu;
                    $isSkill = $jutsu && mt_rand(1, 100) <= 35;
                    $dmg = max(20, (int) (($dAtk * ($isSkill ? 1.85 : 1.35)) - ($aDef * 0.42)) + mt_rand(-10, 15));
                    $aHp = max(0, $aHp - $dmg);
                    $move = $isSkill ? "jurus {$jutsu->name}" : 'serangan balik';
                    $roundActions[] = "[{$opponent->username}] {$dName} memakai {$move} -> {$dmg} DMG ke {$aName} (Sisa HP: {$aHp})";

                    if ($aHp <= 0) {
                        $roundActions[] = "{$aName} milik {$user->username} tumbang!";
                        $aIdx++;
                        if ($aIdx < $atkTeam->count()) {
                            $aCur = $atkTeam[$aIdx];
                            $aHp = $scaleStat($aCur->hp, $atkMult['hp']);
                            $roundActions[] = "{$user->username} mengirim {$aCur->master->name}!";
                        } else {
                            $playerWon = false;
                        }
                        break;
                    }
                }
            }

            $logs[] = ['round' => $round, 'actions' => $roundActions];
            if ($aIdx >= $atkTeam->count() || $dIdx >= $defTeam->count()) {
                break;
            }
            $round++;
        }

        if ($round > 30 && $dIdx < $defTeam->count() && $aIdx < $atkTeam->count()) {
            $playerWon = $myProf['team_cp'] >= $oppProf['team_cp'];
        }

        $ptsDelta = $playerWon ? 25 : -10;
        $rewardGold = $playerWon ? 15 : 0;
        $rewardSilver = $playerWon ? 15000 : 3000;

        DB::transaction(function () use ($user, $opponent, $playerWon, $ptsDelta, $rewardGold, $rewardSilver) {
            $curPts = (int) (DB::table('users')->where('id', $user->id)->value('arena_points') ?? 0);
            $newPts = max(0, $curPts + $ptsDelta);

            $user->stamina = max(0, $user->stamina - 5);
            $user->gold += $rewardGold;
            $user->silver += $rewardSilver;
            $user->save();

            DB::table('users')->where('id', $user->id)->update(['arena_points' => $newPts]);

            DB::table('pvp_matches')->insert([
                'attacker_id' => $user->id,
                'defender_id' => $opponent->id,
                'winner_id' => $playerWon ? $user->id : $opponent->id,
                'points_delta' => $ptsDelta,
                'reward_gold' => $rewardGold,
                'reward_silver' => $rewardSilver,
                'created_at' => now(),
            ]);
        });

        return back()->with('pvp_result', [
            'won' => $playerWon,
            'opponent' => $opponent->username,
            'points_delta' => $ptsDelta,
            'reward_gold' => $rewardGold,
            'reward_silver' => $rewardSilver,
            'logs' => $logs,
        ]);
    }
}

