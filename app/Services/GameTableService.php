<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GameTableService
{
    private static ?array $skillsById = null;
    private static ?array $rolesById = null;

    /**
     * Load a Cocos2d-x JS table file (e.g. Skill.js, Role.js) into an associative array keyed by ID.
     */
    private static function loadTable(string $filename): array
    {
        $candidates = [
            public_path("gamedata_emu/nh-ota/releases/1.0.0/UI/tables/{$filename}"),
            base_path("gamedata/files/UI/tables/{$filename}"),
        ];

        foreach ($candidates as $path) {
            if (!file_exists($path)) {
                continue;
            }
            $raw = file_get_contents($path);
            if ($raw === false) {
                continue;
            }
            $idx = strpos($raw, '[{');
            if ($idx === false) {
                continue;
            }
            $jsonPart = substr($raw, $idx);
            $endIdx = strrpos($jsonPart, '}]');
            if ($endIdx !== false) {
                $jsonPart = substr($jsonPart, 0, $endIdx + 2);
            }
            $decoded = json_decode($jsonPart, true);
            if (is_array($decoded)) {
                $map = [];
                foreach ($decoded as $row) {
                    $id = (int) ($row['id'] ?? 0);
                    if ($id > 0) {
                        $map[$id] = $row;
                    }
                }
                return $map;
            }
        }

        return [];
    }

    public static function getSkills(): array
    {
        if (self::$skillsById === null) {
            self::$skillsById = self::loadTable('Skill.js');
        }
        return self::$skillsById;
    }

    public static function getRoles(): array
    {
        if (self::$rolesById === null) {
            self::$rolesById = self::loadTable('Role.js');
        }
        return self::$rolesById;
    }

    /**
     * Get Skill.js type:
     * 0 = Ninjutsu, 1 = Summon (with imgTls), 2 = Special/UR, 3 = Bijuu, 4 = Passive/Combo
     */
    public static function getSkillType(int $skillId): int
    {
        $skills = self::getSkills();
        if (isset($skills[$skillId]) && isset($skills[$skillId]['type'])) {
            return (int) $skills[$skillId]['type'];
        }
        return 0;
    }

    /**
     * Get authentic skill ID pools matching game_server.py
     */
    public static function getNinjutsuSkillIds(): array
    {
        $ids = [];
        foreach (self::getSkills() as $sid => $row) {
            $type = isset($row['type']) ? (int) $row['type'] : -1;
            $qual = (int) ($row['quality'] ?? 0);
            if ($type === 0 && !empty($row['icon']) && $sid >= 1001 && $sid <= 1350 && $qual >= 1 && $qual <= 8) {
                $ids[] = $sid;
            }
        }
        return $ids;
    }

    public static function getSummonSkillIds(): array
    {
        $ids = [];
        foreach (self::getSkills() as $sid => $row) {
            $type = isset($row['type']) ? (int) $row['type'] : -1;
            $qual = (int) ($row['quality'] ?? 0);
            if ($type === 1 && !empty($row['imgTls']) && $qual >= 1 && $qual <= 8) {
                $ids[] = $sid;
            }
        }
        return $ids;
    }

    public static function getBijuSkillIds(): array
    {
        $ids = [];
        foreach (self::getSkills() as $sid => $row) {
            $type = isset($row['type']) ? (int) $row['type'] : -1;
            if ($type === 3) {
                $ids[] = $sid;
            }
        }
        return $ids;
    }

    /**
     * Return ['ninjutsu' => int, 'summon' => int|null, 'biju' => int|null] from Role.js
     */
    public static function getRoleStarterSkills(int $ninjaId, ?int $fallbackSpecId = 0): array
    {
        $roles = self::getRoles();
        $roleRow = $roles[$ninjaId] ?? null;
        $rawParts = [];

        if ($roleRow && !empty($roleRow['skill'])) {
            foreach (explode('|', (string) $roleRow['skill']) as $p) {
                $p = trim($p);
                if (ctype_digit($p) && (int) $p > 0) {
                    $rawParts[] = (int) $p;
                }
            }
        }

        if (empty($rawParts) && $fallbackSpecId && $fallbackSpecId > 0) {
            $rawParts[] = $fallbackSpecId;
        }

        $nin = 0;
        $sum = null;
        $biju = null;

        foreach ($rawParts as $sid) {
            $t = self::getSkillType($sid);
            if ($t === 1) {
                if ($sum === null) $sum = $sid;
            } elseif ($t === 3) {
                if ($biju === null) $biju = $sid;
            } else {
                if ($nin === 0) $nin = $sid;
            }
        }

        return [
            'ninjutsu' => $nin ?: ($fallbackSpecId ?: 1007),
            'summon' => $sum,
            'biju' => $biju,
        ];
    }

    /**
     * Ensure gacha_rates table exists and return configured rates.
     */
    public static function ensureRatesTable(): void
    {
        if (!Schema::hasTable('gacha_rates')) {
            DB::statement("CREATE TABLE IF NOT EXISTS `gacha_rates` (
                `pool_key` VARCHAR(64) NOT NULL PRIMARY KEY,
                `rates_json` TEXT NOT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public static function defaultRates(): array
    {
        return [
            'ninja_basic' => ['D' => 55.0, 'C' => 35.0, 'B' => 8.5, 'A' => 1.4, 'S' => 0.1],
            'ninja_advanced' => ['B' => 55.0, 'A' => 32.0, 'S' => 9.0, 'SS' => 3.0, 'SSS' => 0.8, 'UR' => 0.2],
            'ninja_special_slot10' => ['A' => 50.0, 'S' => 30.0, 'SS' => 14.0, 'SSS' => 4.5, 'UR' => 1.5],
            'ninja_crane' => ['S' => 88.4, 'SS' => 9.0, 'SSS' => 2.0, 'UR' => 0.6],
            'jutsu_silver' => ['D' => 45.0, 'C' => 45.0, 'B' => 10.0],
            'jutsu_gold' => ['C' => 28.0, 'B' => 28.0, 'A' => 20.0, 'S' => 13.0, 'SS' => 7.0, 'SSS' => 3.0, 'UR' => 1.0],
            'jutsu_summon' => ['D' => 32.0, 'C' => 28.0, 'B' => 22.0, 'A' => 13.0, 'S' => 5.0],
            'jutsu_biju' => ['B' => 30.0, 'A' => 30.0, 'S' => 25.0, 'SS' => 15.0],
        ];
    }

    public static function getRates(string $poolKey): array
    {
        $defaults = self::defaultRates();
        $fallback = $defaults[$poolKey] ?? [];

        try {
            self::ensureRatesTable();
            $row = DB::table('gacha_rates')->where('pool_key', $poolKey)->first();
            if ($row && !empty($row->rates_json)) {
                $decoded = json_decode($row->rates_json, true);
                if (is_array($decoded) && !empty($decoded)) {
                    $clean = [];
                    foreach ($decoded as $grade => $val) {
                        $clean[(string) $grade] = max(0.0, (float) $val);
                    }
                    if (array_sum($clean) > 0) {
                        return $clean;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback to defaults if DB unavailable
        }

        return $fallback;
    }

    public static function rollGradeFromRates(array $rates): string
    {
        $total = array_sum($rates);
        if ($total <= 0) {
            return (string) array_key_first($rates);
        }

        $rand = mt_rand(1, 100000) / 100000 * $total;
        $upto = 0.0;
        foreach ($rates as $grade => $weight) {
            $upto += (float) $weight;
            if ($rand <= $upto) {
                return (string) $grade;
            }
        }

        return (string) array_key_last($rates);
    }
}

