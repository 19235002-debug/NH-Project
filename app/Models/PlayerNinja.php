<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $ninja_id
 * @property int $level
 * @property int $exp
 * @property int $is_main
 * @property int $deploy_slot
 * @property int|null $jutsu_slot_1
 * @property int|null $jutsu_slot_2
 * @property int|null $jutsu_slot_3
 * @property int|null $jutsu_slot_4
 * @property int|null $jutsu_slot_5
 * @property int|null $summon_jutsu_id
 * @property int|null $biju_jutsu_id
 * @property-read int $atk
 * @property-read int $def
 * @property-read int $hp
 * @property-read int $speed
 * @property-read int $combat_power
 * @property-read \App\Models\MasterNinja|null $master
 * @property-read \App\Models\MasterJutsu|null $jutsu1
 * @property-read \App\Models\MasterJutsu|null $jutsu2
 * @property-read \App\Models\MasterJutsu|null $jutsu3
 * @property-read \App\Models\MasterJutsu|null $jutsu4
 * @property-read \App\Models\MasterJutsu|null $jutsu5
 * @property-read \App\Models\MasterJutsu|null $summonJutsu
 * @property-read \App\Models\MasterJutsu|null $bijuJutsu
 */
class PlayerNinja extends Model
{
    protected $table = 'player_ninjas';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'ninja_id', 'level', 'exp', 'is_main', 'deploy_slot',
        'slv', 'star_pt', 'qlv',
        'jutsu_slot_1', 'jutsu_slot_2', 'jutsu_slot_3', 'jutsu_slot_4', 'jutsu_slot_5',
        'summon_jutsu_id', 'biju_jutsu_id',
        'hp_growth', 'atk_growth', 'def_growth', 'speed_growth'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function master()
    {
        return $this->belongsTo(MasterNinja::class, 'ninja_id');
    }

    public function jutsu1()
    {
        return $this->belongsTo(MasterJutsu::class, 'jutsu_slot_1');
    }

    public function jutsu2()
    {
        return $this->belongsTo(MasterJutsu::class, 'jutsu_slot_2');
    }

    public function jutsu3()
    {
        return $this->belongsTo(MasterJutsu::class, 'jutsu_slot_3');
    }

    public function jutsu4()
    {
        return $this->belongsTo(MasterJutsu::class, 'jutsu_slot_4');
    }

    public function jutsu5()
    {
        return $this->belongsTo(MasterJutsu::class, 'jutsu_slot_5');
    }

    public function summonJutsu()
    {
        return $this->belongsTo(MasterJutsu::class, 'summon_jutsu_id');
    }

    public function bijuJutsu()
    {
        return $this->belongsTo(MasterJutsu::class, 'biju_jutsu_id');
    }

    public function getStarsAttribute(): int
    {
        return max(0, (int) ($this->slv ?? 0)) % 5;
    }

    private function calcScaledStat(int $base): int
    {
        $lv = max(1, (int) ($this->level ?? 1));
        $slv = max(0, (int) ($this->slv ?? 0));
        $qlv = max(0, (int) ($this->qlv ?? 0));
        return (int) round((1.0 + 0.1 * ($lv - 1)) * $base * (1.0 + 0.05 * ($qlv + $slv)));
    }

    // Calculated dynamic combat stats based on level, star/color (`slv`), and Soul Fusion (`qlv`)
    public function getAtkAttribute(): int
    {
        $base = $this->master ? (int)$this->master->base_atk : 100;
        return $this->calcScaledStat($base);
    }

    public function getDefAttribute(): int
    {
        $base = $this->master ? (int)$this->master->base_def : 80;
        return $this->calcScaledStat($base);
    }

    public function getHpAttribute(): int
    {
        $base = $this->master ? (int)$this->master->base_hp : 500;
        return $this->calcScaledStat($base);
    }

    public function getSpeedAttribute(): int
    {
        $base = $this->master ? (int)$this->master->base_speed : 90;
        return $this->calcScaledStat($base);
    }

    public function getCombatPowerAttribute(): int
    {
        return $this->atk + $this->def + (int)($this->hp / 5) + $this->speed;
    }

    public function isDeployed(): bool
    {
        return in_array($this->is_main, [1, 2, 3]);
    }

    public function getSlotNameAttribute(): ?string
    {
        return match ((int)$this->is_main) {
            1 => 'Slot 1 (Leader)',
            2 => 'Slot 2 (Mid)',
            3 => 'Slot 3 (Rear)',
            default => null,
        };
    }
}

