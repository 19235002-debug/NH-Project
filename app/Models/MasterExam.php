<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $enemy_role_id
 * @property int $enemy_level
 * @property int $reward_exp
 * @property int $reward_rxp
 * @property int $reward_silver
 * @property float $drop_rate
 * @property int $group_id
 * @property-read int $floor
 * @property-read int $reward_gold
 * @property-read string|null $enemy_name
 * @property-read \App\Models\MasterNinja|null $enemy
 */
class MasterExam extends Model
{
    protected $table = 'master_exams';
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id',
        'enemy_role_id',
        'enemy_level',
        'reward_exp',
        'reward_rxp',
        'reward_silver',
        'drop_rate',
        'group_id',
    ];

    public function enemy()
    {
        return $this->belongsTo(MasterNinja::class, 'enemy_role_id', 'id');
    }

    public function getFloorAttribute(): int
    {
        return (int) ($this->attributes['id'] ?? $this->attributes['floor'] ?? 1);
    }

    public function getEnemyNameAttribute(): ?string
    {
        if (!empty($this->attributes['enemy_name'])) {
            return $this->attributes['enemy_name'];
        }
        return $this->enemy ? $this->enemy->name : null;
    }

    public function getRewardGoldAttribute(): int
    {
        if (isset($this->attributes['reward_gold']) && $this->attributes['reward_gold'] > 0) {
            return (int) $this->attributes['reward_gold'];
        }
        $fl = $this->floor;
        return ($fl % 5 === 0) ? max(20, $fl * 10) : max(10, $fl * 5);
    }
}
