<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $username
 * @property string|null $email
 * @property string $role
 * @property int|bool $is_banned
 * @property string|null $ban_reason
 * @property string $password_hash
 * @property int $level
 * @property int $exp
 * @property int $silver
 * @property int $gold
 * @property int $stamina
 * @property int $vip_level
 * @property int|null $avatar_ninja_id
 * @property string|null $last_ramen_claim
 * @property int $exam_floor
 * @property int $map_chapter
 * @property int $map_stage
 * @property int $gacha_pity
 * @property int $crane_pity
 * @property-read \App\Models\PlayerNinja|null $mainNinja
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerNinja> $deployedNinjas
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerNinja> $playerNinjas
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PlayerJutsu> $playerJutsus
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';
    public $timestamps = false;

    protected $fillable = [
        'username',
        'email',
        'role',
        'is_banned',
        'ban_reason',
        'password_hash',
        'level',
        'exp',
        'silver',
        'gold',
        'stamina',
        'vip_level',
        'avatar_ninja_id',
        'last_ramen_claim',
        'exam_floor',
        'map_chapter',
        'map_stage',
        'gacha_pity',
        'crane_pity'
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function playerNinjas()
    {
        return $this->hasMany(PlayerNinja::class, 'user_id');
    }

    public function mainNinja()
    {
        return $this->hasOne(PlayerNinja::class, 'user_id')->where('is_main', 1);
    }

    public function deployedNinjas()
    {
        return $this->hasMany(PlayerNinja::class, 'user_id')
            ->whereIn('is_main', [1, 2, 3])
            ->orderBy('is_main', 'asc');
    }

    public function playerJutsus()
    {
        return $this->hasMany(PlayerJutsu::class, 'user_id');
    }
}

