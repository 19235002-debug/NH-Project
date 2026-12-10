@extends('layouts.player')

@section('title', 'Profil Akun - Ninja Heroes')

@section('content')
<div class="max-w-xl mx-auto space-y-5 animate-fade-in">

    <div class="glass-panel p-5 space-y-3">
        <h1 class="font-title font-bold text-xl text-white">Profil Akun</h1>
        <div class="grid grid-cols-3 gap-2.5 text-xs">
            <div class="p-3 rounded-xl bg-slate-950/60 border border-white/5">
                <div class="text-slate-400">Username</div>
                <div class="font-bold text-white font-mono mt-0.5 truncate">{{ $user->username }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-950/60 border border-white/5">
                <div class="text-slate-400">Level &amp; VIP</div>
                <div class="font-bold text-amber-300 font-mono mt-0.5">Lv.{{ $user->level }} · VIP {{ $user->vip_level }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-950/60 border border-white/5">
                <div class="text-slate-400">Email</div>
                <div class="font-bold text-slate-200 mt-0.5 truncate">{{ $user->email ?: '-' }}</div>
            </div>
        </div>
    </div>

    <div class="glass-panel p-5 sm:p-6 space-y-4">
        <h2 class="font-title font-bold text-base text-white">Ganti Password</h2>

        @if($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('player.profile.password') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label for="curPwd" class="block font-semibold text-slate-300 mb-1">Password Lama</label>
                <input id="curPwd" type="password" name="current_password" required class="input-ninja" placeholder="••••••••">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="newPwd" class="block font-semibold text-slate-300 mb-1">Password Baru</label>
                    <input id="newPwd" type="password" name="password" required minlength="4" class="input-ninja" placeholder="Min. 4 karakter">
                </div>
                <div>
                    <label for="newPwdConf" class="block font-semibold text-slate-300 mb-1">Ulangi Password Baru</label>
                    <input id="newPwdConf" type="password" name="password_confirmation" required minlength="4" class="input-ninja" placeholder="Ketik ulang">
                </div>
            </div>

            <button type="submit" class="btn-ninja-primary text-xs py-2.5 px-5">
                Simpan Password Baru
            </button>
        </form>
    </div>

</div>
@endsection
