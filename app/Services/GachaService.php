<?php

namespace App\Services;

use App\Models\User;
use App\Models\MasterNinja;
use App\Models\PlayerNinja;
use App\Models\MasterJutsu;
use App\Models\MasterBeast;
use App\Models\PlayerJutsu;
use Illuminate\Support\Facades\DB;
use Exception;

class GachaService
{
    const BASIC_SILVER_COST = 30000;
    const ADVANCED_GOLD_COST = 298;
    const SPECIAL_10X_GOLD_COST = 2980;
    const CRANE_GOLD_COST = 298;
    const CRANE_10X_GOLD_COST = 2980;
    const UR_PITY_THRESHOLD = 50;

    /**
     * Get gacha metadata, rates, costs, roster, and player pity status
     */
    public function getInfo(User $user): array
    {
        $allGachaNinjas = MasterNinja::where('gacha_available', 1)
            ->orderBy('quality', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $rosterByGrade = [];
        foreach ($allGachaNinjas as $n) {
            $g = $n->grade;
            if (!isset($rosterByGrade[$g])) {
                $rosterByGrade[$g] = [];
            }
            $rosterByGrade[$g][] = [
                'id' => $n->id,
                'name' => $n->name,
                'grade' => $n->grade,
                'element' => $n->element ?? 'Neutral',
                'xmlfile' => $n->xmlfile ?? 'ninja',
                'quality' => (int)$n->quality,
                'base_atk' => (int)$n->base_atk,
                'base_def' => (int)$n->base_def,
                'base_hp' => (int)$n->base_hp,
                'base_speed' => (int)$n->base_speed,
                'description' => $n->description ?? ''
            ];
        }

        $fmt = static function (array $rates): array {
            $out = [];
            foreach ($rates as $g => $v) {
                $out[$g] = number_format((float) $v, 1) . '%';
            }
            return $out;
        };

        return [
            'pity' => [
                'current' => (int)$user->gacha_pity,
                'threshold' => self::UR_PITY_THRESHOLD,
                'crane_current' => (int)$user->crane_pity,
                'remaining' => max(0, self::UR_PITY_THRESHOLD - (int)$user->gacha_pity)
            ],
            'costs' => [
                'basic' => ['silver' => self::BASIC_SILVER_COST, 'gold' => 0, 'count' => 1],
                'advanced' => ['silver' => 0, 'gold' => self::ADVANCED_GOLD_COST, 'count' => 1],
                'special' => ['silver' => 0, 'gold' => self::SPECIAL_10X_GOLD_COST, 'count' => 10],
                'crane' => ['silver' => 0, 'gold' => self::CRANE_GOLD_COST, 'count' => 1],
                'crane_10x' => ['silver' => 0, 'gold' => self::CRANE_10X_GOLD_COST, 'count' => 10]
            ],
            'rates' => [
                'basic' => $fmt(GameTableService::getRates('ninja_basic')),
                'advanced' => $fmt(GameTableService::getRates('ninja_advanced')),
                'special_guarantee_slot' => $fmt(GameTableService::getRates('ninja_special_slot10')),
                'crane' => $fmt(GameTableService::getRates('ninja_crane')),
            ],
            'roster' => $rosterByGrade,
            'user_currency' => [
                'silver' => (int)$user->silver,
                'gold' => (int)$user->gold
            ]
        ];
    }

    /**
     * Perform recruitment pull
     */
    public function pull(User $user, string $hutType): array
    {
        $hutKey = strtolower(trim($hutType));
        if ($hutKey === 'advanced_10x') $hutKey = 'special';

        $costSilver = 0;
        $costGold = 0;
        $pullCount = 1;
        $isCrane = false;

        switch ($hutKey) {
            case 'basic':
                $costSilver = self::BASIC_SILVER_COST;
                $pullCount = 1;
                if ($user->silver < $costSilver) {
                    throw new Exception("Silver tidak mencukupi. Diperlukan " . number_format($costSilver) . " Silver.");
                }
                break;

            case 'advanced':
                $costGold = self::ADVANCED_GOLD_COST;
                $pullCount = 1;
                if ($user->gold < $costGold) {
                    throw new Exception("Gold tidak mencukupi. Diperlukan " . number_format($costGold) . " Gold.");
                }
                break;

            case 'special':
                $costGold = self::SPECIAL_10X_GOLD_COST;
                $pullCount = 10;
                if ($user->gold < $costGold) {
                    throw new Exception("Gold tidak mencukupi. Diperlukan " . number_format($costGold) . " Gold untuk 10x Capture.");
                }
                break;

            case 'crane':
                $costGold = self::CRANE_GOLD_COST;
                $pullCount = 1;
                $isCrane = true;
                if ($user->gold < $costGold) {
                    throw new Exception("Gold tidak mencukupi. Diperlukan " . number_format($costGold) . " Gold.");
                }
                break;

            case 'crane_10x':
                $costGold = self::CRANE_10X_GOLD_COST;
                $pullCount = 10;
                $isCrane = true;
                if ($user->gold < $costGold) {
                    throw new Exception("Gold tidak mencukupi. Diperlukan " . number_format($costGold) . " Gold untuk 10x Claw Crane.");
                }
                break;

            default:
                throw new Exception("Tipe rekrutmen tidak valid.");
        }

        $currentPity = (int)$user->gacha_pity;
        $currentCranePity = (int)$user->crane_pity;
        $pityTriggered = false;
        $recruitedList = [];

        $hasAnyNinja = $user->playerNinjas()->exists();

        for ($i = 0; $i < $pullCount; $i++) {
            $isGuaranteedSlot = ($hutKey === 'special' && $i === ($pullCount - 1));
            $targetGrade = 'D';

            if ($isCrane) {
                $currentCranePity++;
                $targetGrade = $this->rollCraneGrade();
            } else {
                if ($hutKey === 'basic') {
                    $targetGrade = $this->rollBasicGrade();
                } elseif ($isGuaranteedSlot) {
                    $currentPity++;
                    $targetGrade = $this->rollGuaranteedGrade();
                } else {
                    $currentPity++;
                    $targetGrade = $this->rollAdvancedGrade();
                }
            }

            // Fetch ninja of target grade
            $ninjaRow = MasterNinja::where('grade', $targetGrade)
                ->where('gacha_available', 1)
                ->inRandomOrder()
                ->first();

            if (!$ninjaRow) {
                $ninjaRow = MasterNinja::where('gacha_available', 1)->inRandomOrder()->first();
            }

            $recruitedList[] = [
                'target_grade' => $targetGrade,
                'data' => $ninjaRow,
                'is_guaranteed' => $isGuaranteedSlot,
                'is_pity' => false
            ];
        }

        // Automatic 50/50 Guarantee Bonus UR Ninja WITHOUT consuming/replacing the captured ninja!
        if ($isCrane) {
            while ($currentCranePity >= self::UR_PITY_THRESHOLD) {
                $currentCranePity -= self::UR_PITY_THRESHOLD;
                $pityTriggered = true;
                $urNinja = MasterNinja::where('grade', 'UR')->where('gacha_available', 1)->inRandomOrder()->first();
                if ($urNinja) {
                    $recruitedList[] = [
                        'target_grade' => 'UR',
                        'data' => $urNinja,
                        'is_guaranteed' => true,
                        'is_pity' => true
                    ];
                }
            }
        } elseif (in_array($hutKey, ['advanced', 'special'], true)) {
            while ($currentPity >= self::UR_PITY_THRESHOLD) {
                $currentPity -= self::UR_PITY_THRESHOLD;
                $pityTriggered = true;
                $urNinja = MasterNinja::where('grade', 'UR')->where('gacha_available', 1)->inRandomOrder()->first();
                if ($urNinja) {
                    $recruitedList[] = [
                        'target_grade' => 'UR',
                        'data' => $urNinja,
                        'is_guaranteed' => true,
                        'is_pity' => true
                    ];
                }
            }
        }

        // Database transaction
        $formattedNinjas = [];
        DB::transaction(function () use (
            $user, $costSilver, $costGold, $isCrane, $currentCranePity, $currentPity,
            $recruitedList, $hasAnyNinja, &$formattedNinjas
        ) {
            // Deduct user currency
            $user->silver -= $costSilver;
            $user->gold -= $costGold;
            if ($isCrane) {
                $user->crane_pity = $currentCranePity;
            } else {
                $user->gacha_pity = $currentPity;
            }
            $user->save();

            // Insert into player_ninjas
            foreach ($recruitedList as $idx => $item) {
                $recruited = $item['data'];
                $isMain = (!$hasAnyNinja && $idx === 0) ? 1 : 0;

                $starter = GameTableService::getRoleStarterSkills(
                    (int) $recruited->id,
                    (int) ($recruited->special_jutsu_id ?? 1007)
                );

                $pn = PlayerNinja::create([
                    'user_id' => $user->id,
                    'ninja_id' => $recruited->id,
                    'level' => 1,
                    'exp' => 0,
                    'is_main' => $isMain,
                    'jutsu_slot_1' => $starter['ninjutsu'],
                    'jutsu_slot_2' => null,
                    'jutsu_slot_3' => null,
                    'summon_jutsu_id' => $starter['summon'],
                    'biju_jutsu_id' => $starter['biju'],
                ]);

                $formattedNinjas[] = [
                    'player_ninja_id' => $pn->id,
                    'ninja_id' => $recruited->id,
                    'name' => $recruited->name,
                    'title' => $recruited->grade . '-Rank Shinobi',
                    'xmlfile' => $recruited->xmlfile ?? 'ninja',
                    'quality' => (int)$recruited->quality,
                    'grade' => $recruited->grade,
                    'chakra_type' => (int)$recruited->chakra_type,
                    'element' => $recruited->element ?? 'None',
                    'base_hp' => (int)$recruited->base_hp,
                    'base_atk' => (int)$recruited->base_atk,
                    'base_def' => (int)$recruited->base_def,
                    'base_speed' => (int)$recruited->base_speed,
                    'special_jutsu_id' => (int)$recruited->special_jutsu_id,
                    'description' => $recruited->description ?? '',
                    'is_guaranteed' => $item['is_guaranteed'],
                    'is_pity' => $item['is_pity']
                ];
            }
        });

        return [
            'hut_type' => $hutKey,
            'count' => $pullCount,
            'recruited_ninjas' => $formattedNinjas,
            'recruited_ninja' => $formattedNinjas[0],
            'pity' => [
                'current' => $isCrane ? $currentCranePity : $currentPity,
                'threshold' => self::UR_PITY_THRESHOLD,
                'remaining' => max(0, self::UR_PITY_THRESHOLD - ($isCrane ? $currentCranePity : $currentPity)),
                'triggered' => $pityTriggered
            ],
            'cost_deducted' => [
                'silver' => $costSilver,
                'gold' => $costGold
            ],
            'user_currency' => [
                'silver' => (int)$user->silver,
                'gold' => (int)$user->gold
            ]
        ];
    }

    private function rollBasicGrade(): string
    {
        return GameTableService::rollGradeFromRates(GameTableService::getRates('ninja_basic'));
    }

    private function rollAdvancedGrade(): string
    {
        return GameTableService::rollGradeFromRates(GameTableService::getRates('ninja_advanced'));
    }

    private function rollGuaranteedGrade(): string
    {
        return GameTableService::rollGradeFromRates(GameTableService::getRates('ninja_special_slot10'));
    }

    private function rollCraneGrade(): string
    {
        return GameTableService::rollGradeFromRates(GameTableService::getRates('ninja_crane'));
    }

    const JUTSU_SILVER_COST = 30000;
    const JUTSU_GOLD_COST = 50;
    const SUMMON_GOLD_COST = 98;
    const BIJU_GOLD_COST = 298;

    public function pullJutsu(User $user, string $type): array
    {
        $costSilver = 0;
        $costGold = 0;
        $pool = collect();

        // 1. Determine cost and strictly separated authentic Skill.js pool
        if ($type === 'ninjutsu_silver') {
            $costSilver = self::JUTSU_SILVER_COST;
            if ($user->silver < $costSilver) {
                throw new Exception("Silver tidak cukup. Diperlukan 30,000 Silver.");
            }
            $grade = GameTableService::rollGradeFromRates(GameTableService::getRates('jutsu_silver'));
            $ninIds = GameTableService::getNinjutsuSkillIds();
            $pool = MasterJutsu::whereIn('id', $ninIds)->where('grade', $grade)->get();
            if ($pool->isEmpty()) {
                $pool = MasterJutsu::whereIn('id', $ninIds)->get();
            }
        } elseif ($type === 'ninjutsu_gold') {
            $costGold = self::JUTSU_GOLD_COST;
            if ($user->gold < $costGold) {
                throw new Exception("Gold tidak cukup. Diperlukan 50 Gold.");
            }
            $grade = GameTableService::rollGradeFromRates(GameTableService::getRates('jutsu_gold'));
            $ninIds = GameTableService::getNinjutsuSkillIds();
            $pool = MasterJutsu::whereIn('id', $ninIds)->where('grade', $grade)->get();
            if ($pool->isEmpty()) {
                $pool = MasterJutsu::whereIn('id', $ninIds)->get();
            }
        } elseif ($type === 'summon') {
            $costGold = self::SUMMON_GOLD_COST;
            if ($user->gold < $costGold) {
                throw new Exception("Gold tidak cukup. Diperlukan 98 Gold.");
            }
            $grade = GameTableService::rollGradeFromRates(GameTableService::getRates('jutsu_summon'));
            $sumIds = GameTableService::getSummonSkillIds();
            $pool = MasterJutsu::whereIn('id', $sumIds)->where('grade', $grade)->get();
            if ($pool->isEmpty()) {
                $pool = MasterJutsu::whereIn('id', $sumIds)->get();
            }
        } elseif ($type === 'biju') {
            $costGold = self::BIJU_GOLD_COST;
            if ($user->gold < $costGold) {
                throw new Exception("Gold tidak cukup. Diperlukan 298 Gold.");
            }
            $grade = GameTableService::rollGradeFromRates(GameTableService::getRates('jutsu_biju'));
            $bijuIds = GameTableService::getBijuSkillIds();
            if (empty($bijuIds)) {
                $beasts = MasterBeast::all();
                foreach ($beasts as $b) {
                    $bijuIds = array_merge($bijuIds, $b->skill_ids);
                }
                $bijuIds = array_unique($bijuIds);
            }
            $pool = MasterJutsu::whereIn('id', $bijuIds)->where('grade', $grade)->get();
            if ($pool->isEmpty()) {
                $pool = MasterJutsu::whereIn('id', $bijuIds)->get();
            }
        } else {
            throw new Exception("Tipe Gacha Jutsu tidak valid.");
        }

        if ($pool->isEmpty()) {
            $pool = MasterJutsu::inRandomOrder()->take(5)->get();
        }

        $drawnJutsu = $pool->random();

        // Transaction: deduct currency and add jutsu to player_jutsus
        DB::transaction(function () use ($user, $costSilver, $costGold, $drawnJutsu) {
            $user->silver -= $costSilver;
            $user->gold -= $costGold;
            $user->save();

            $pj = PlayerJutsu::where('user_id', $user->id)
                ->where('jutsu_id', $drawnJutsu->id)
                ->first();
            if ($pj) {
                $pj->quantity += 1;
                $pj->save();
            } else {
                PlayerJutsu::create([
                    'user_id' => $user->id,
                    'jutsu_id' => $drawnJutsu->id,
                    'quantity' => 1
                ]);
            }
        });

        return [
            'jutsu' => [
                'id' => $drawnJutsu->id,
                'name' => $drawnJutsu->name,
                'category' => $drawnJutsu->category,
                'grade' => $drawnJutsu->grade,
                'icon' => $drawnJutsu->icon ?? 'skill_001',
                'description' => $drawnJutsu->description,
                'damage' => $drawnJutsu->desc_dmg,
                'turn' => $drawnJutsu->desc_turn
            ],
            'cost_deducted' => [
                'silver' => $costSilver,
                'gold' => $costGold
            ],
            'user_currency' => [
                'silver' => (int)$user->silver,
                'gold' => (int)$user->gold
            ]
        ];
    }
}
