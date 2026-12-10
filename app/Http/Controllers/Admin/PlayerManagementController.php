<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\MasterNinja;
use App\Models\MasterJutsu;
use App\Models\PlayerNinja;
use App\Models\PlayerJutsu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PlayerManagementController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->get('q', ''));
        $query = User::withCount(['playerNinjas', 'playerJutsus']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $players = $query->orderBy('id', 'desc')->paginate(15)->appends($request->query());
        $masterNinjas = MasterNinja::orderBy('quality', 'desc')->orderBy('name', 'asc')->get();
        $masterJutsus = MasterJutsu::orderBy('quality', 'desc')->orderBy('name', 'asc')->get();

        return view('admin.players', compact('players', 'search', 'masterNinjas', 'masterJutsus'));
    }

    private function syncUserPassword(User $user, string $plainPassword): void
    {
        $user->password_hash = Hash::make($plainPassword);
        $user->save();

        try {
            if (!Schema::hasColumn('users', 'password_md5')) {
                DB::statement('ALTER TABLE users ADD COLUMN password_md5 VARCHAR(32) NULL');
            }
            if (!Schema::hasColumn('users', 'password_lower_md5')) {
                DB::statement('ALTER TABLE users ADD COLUMN password_lower_md5 VARCHAR(32) NULL');
            }
            DB::table('users')->where('id', $user->id)->update([
                'password_md5' => md5($plainPassword),
                'password_lower_md5' => md5(strtolower($plainPassword)),
            ]);
        } catch (\Throwable $e) {
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:40|unique:users,username',
            'password' => 'required|string|min:4|max:64',
            'role' => 'required|in:user,admin',
            'gold' => 'nullable|integer|min:0',
            'silver' => 'nullable|integer|min:0',
            'vip_level' => 'nullable|integer|min:0|max:12',
        ]);

        $user = User::create([
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['username'])) . '@ninja.local',
            'role' => $validated['role'],
            'is_banned' => 0,
            'password_hash' => Hash::make($validated['password']),
            'level' => 1,
            'exp' => 0,
            'silver' => (int) ($validated['silver'] ?? 50000),
            'gold' => (int) ($validated['gold'] ?? 500),
            'stamina' => 100,
            'vip_level' => (int) ($validated['vip_level'] ?? 0),
            'avatar_ninja_id' => 9,
            'exam_floor' => 1,
            'map_chapter' => 1,
            'map_stage' => 1,
            'gacha_pity' => 0,
            'crane_pity' => 0,
        ]);

        $this->syncUserPassword($user, $validated['password']);

        // Starter Ninja (Naruto ID 9)
        $starterMaster = MasterNinja::find(9) ?: MasterNinja::first();
        if ($starterMaster) {
            $starter = \App\Services\GameTableService::getRoleStarterSkills(
                (int) $starterMaster->id,
                (int) ($starterMaster->special_jutsu_id ?? 1007)
            );
            PlayerNinja::create([
                'user_id' => $user->id,
                'ninja_id' => $starterMaster->id,
                'level' => 1,
                'exp' => 0,
                'is_main' => 1,
                'deploy_slot' => 0,
                'slv' => 0,
                'star_pt' => 0,
                'qlv' => 0,
                'jutsu_slot_1' => $starter['ninjutsu'],
                'summon_jutsu_id' => $starter['summon'],
                'biju_jutsu_id' => $starter['biju'],
            ]);
        }

        return back()->with('success', "Akun baru '{$user->username}' berhasil dibuat dan siap login di Web & APK!");
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'level' => 'required|integer|min:1|max:150',
            'vip_level' => 'required|integer|min:0|max:12',
            'silver' => 'required|integer|min:0',
            'gold' => 'required|integer|min:0',
            'stamina' => 'required|integer|min:0|max:999',
            'role' => 'required|string|in:user,admin',
            'new_password' => 'nullable|string|min:4|max:64',
        ]);

        $player = User::findOrFail($id);
        $player->level = $request->level;
        $player->vip_level = $request->vip_level;
        $player->silver = $request->silver;
        $player->gold = $request->gold;
        $player->stamina = $request->stamina;
        $player->role = $request->role;
        $player->save();

        $pwMsg = '';
        if ($request->filled('new_password')) {
            $this->syncUserPassword($player, (string) $request->input('new_password'));
            $pwMsg = ' Password baru juga berhasil disimpan (sinkron Web & APK).';
        }

        return back()->with('success', "Data pemain {$player->username} berhasil diperbarui!{$pwMsg}");
    }

    public function resetPassword(Request $request, int $id)
    {
        $request->validate([
            'new_password' => 'required|string|min:4|max:64',
        ]);

        $player = User::findOrFail($id);
        $this->syncUserPassword($player, (string) $request->input('new_password'));

        return back()->with('success', "Password akun {$player->username} berhasil direset (berlaku di Web & APK)!");
    }

    public function toggleBan(Request $request, int $id)
    {
        $player = User::findOrFail($id);
        if ($player->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat mem-ban akun Anda sendiri!');
        }

        $player->is_banned = !$player->is_banned;
        $player->ban_reason = $player->is_banned ? ($request->get('reason') ?: 'Ditangguhkan oleh Game Master') : null;
        $player->save();

        $action = $player->is_banned ? 'diblokir (banned)' : 'diaktifkan kembali';
        return back()->with('success', "Status akun {$player->username} berhasil {$action}.");
    }

    public function addNinja(Request $request, int $id)
    {
        $request->validate([
            'ninja_id' => 'required|exists:master_ninjas,id',
            'level' => 'nullable|integer|min:1|max:150',
        ]);

        $player = User::findOrFail($id);
        $master = MasterNinja::findOrFail($request->ninja_id);

        $starter = \App\Services\GameTableService::getRoleStarterSkills(
            (int) $master->id,
            (int) ($master->special_jutsu_id ?? 1007)
        );

        PlayerNinja::create([
            'user_id' => $player->id,
            'ninja_id' => $master->id,
            'level' => max(1, min(150, (int) ($request->input('level') ?: 1))),
            'exp' => 0,
            'is_main' => 0,
            'deploy_slot' => 0,
            'slv' => 0,
            'star_pt' => 0,
            'qlv' => 0,
            'jutsu_slot_1' => $starter['ninjutsu'],
            'jutsu_slot_2' => null,
            'jutsu_slot_3' => null,
            'summon_jutsu_id' => $starter['summon'],
            'biju_jutsu_id' => $starter['biju'],
        ]);

        return back()->with('success', "Berhasil mengirim Ninja [{$master->grade}] {$master->name} ke tas {$player->username}!");
    }

    public function addJutsu(Request $request, int $id)
    {
        $request->validate([
            'jutsu_id' => 'required|exists:master_jutsus,id',
        ]);

        $player = User::findOrFail($id);
        $jutsu = MasterJutsu::findOrFail($request->jutsu_id);

        $pj = PlayerJutsu::where('user_id', $player->id)->where('jutsu_id', $jutsu->id)->first();
        if ($pj) {
            $pj->quantity += 1;
            $pj->save();
        } else {
            PlayerJutsu::create([
                'user_id' => $player->id,
                'jutsu_id' => $jutsu->id,
                'quantity' => 1,
            ]);
        }

        return back()->with('success', "Berhasil mengirim Jutsu [{$jutsu->grade}] {$jutsu->name} ke tas {$player->username}!");
    }

    public function inventory(int $id)
    {
        $player = User::findOrFail($id);

        $ninjas = PlayerNinja::with('master')
            ->where('user_id', $player->id)
            ->orderByDesc('is_main')
            ->orderByDesc('level')
            ->orderByDesc('id')
            ->get()
            ->map(function (PlayerNinja $pn) {
                $m = $pn->master;
                return [
                    'id' => $pn->id,
                    'name' => $m->name ?? ('Ninja #' . $pn->ninja_id),
                    'grade' => $m->grade ?? 'B',
                    'xmlfile' => $m->xmlfile ?? 'mingren',
                    'level' => (int) $pn->level,
                    'slv' => (int) ($pn->slv ?? 0),
                    'is_main' => (int) $pn->is_main,
                    'deploy_slot' => (int) $pn->deploy_slot,
                ];
            });

        $jutsus = PlayerJutsu::with('jutsu')
            ->where('user_id', $player->id)
            ->orderByDesc('id')
            ->get()
            ->map(function (PlayerJutsu $pj) {
                $j = $pj->jutsu;
                return [
                    'id' => $pj->id,
                    'name' => $j->name ?? ('Jutsu #' . $pj->jutsu_id),
                    'grade' => $j->grade ?? 'C',
                    'category' => $j->category ?? 'Ninjutsu',
                    'quantity' => (int) $pj->quantity,
                ];
            });

        return response()->json([
            'player' => ['id' => $player->id, 'username' => $player->username],
            'ninjas' => $ninjas,
            'jutsus' => $jutsus,
        ]);
    }

    public function updateNinjaLevel(Request $request, int $ninjaId)
    {
        $request->validate([
            'level' => 'required|integer|min:1|max:150',
            'slv' => 'nullable|integer|min:0|max:4',
        ]);

        $pn = PlayerNinja::with(['master', 'user'])->findOrFail($ninjaId);
        $pn->level = (int) $request->level;
        if ($request->filled('slv') && Schema::hasColumn('player_ninjas', 'slv')) {
            $pn->slv = (int) $request->slv;
        }
        $pn->save();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'level' => $pn->level, 'slv' => (int) ($pn->slv ?? 0)]);
        }

        return back()->with('success', "Ninja {$pn->master?->name} milik {$pn->user?->username} diubah ke Lv.{$pn->level}!");
    }

    public function destroyNinja(Request $request, int $ninjaId)
    {
        $pn = PlayerNinja::with(['master', 'user'])->findOrFail($ninjaId);
        $name = $pn->master?->name ?? ('#' . $pn->ninja_id);
        $uname = $pn->user?->username ?? '';
        $pn->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', "Ninja {$name} berhasil dihapus dari tas {$uname}.");
    }

    public function destroyJutsu(Request $request, int $playerJutsuId)
    {
        $pj = PlayerJutsu::with(['jutsu', 'user'])->findOrFail($playerJutsuId);
        $name = $pj->jutsu?->name ?? ('#' . $pj->jutsu_id);
        $uname = $pj->user?->username ?? '';
        $pj->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', "Jutsu {$name} berhasil dihapus dari tas {$uname}.");
    }
}
