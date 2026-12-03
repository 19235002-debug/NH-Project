@extends('layouts.player')

@section('title', 'Profil & Keamanan Akun - Ninja Heroes')

@section('content')
@php
    /** @var \App\Models\User $user */
@endphp
<div class="space-y-6 max-w-3xl mx-auto animate-fade-in">

    <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-ninja-cyan/15 border border-ninja-cyan/30 text-[11px] font-bold text-cyan-300 mb-2">
            <i class="fa-solid fa-user-gear"></i> Pengaturan Akun
        </div>
        <h1 class="font-title font-bold text-2xl sm:text-3xl text-white tracking-tight">
            Profil &amp; Ubah Password
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1">
            Informasi akun Anda berlaku untuk masuk di Portal Web maupun Game APK.
        </p>
    </div>

    <!-- Account Info -->
    <div class="glass-panel p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="p-3.5 rounded-xl bg-slate-950/60 border border-white/[0.06]">
            <div class="text-slate-400 mb-1">Username</div>
            <div class="font-bold text-white text-sm font-mono">{{ $user->username }}</div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-950/60 border border-white/[0.06]">
            <div class="text-slate-400 mb-1">Email</div>
            <div class="font-bold text-slate-200 text-sm truncate">{{ $user->email ?: 'Belum diatur' }}</div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-950/60 border border-white/[0.06]">
            <div class="text-slate-400 mb-1">Level / VIP</div>
            <div class="font-bold text-amber-300 text-sm font-mono">Lv. {{ $user->level }} · VIP {{ $user->vip_level }}</div>
        </div>
    </div>

    <!-- Change Password Form -->
    <div class="glass-panel p-6 sm:p-8">
        <h2 class="font-title font-bold text-lg text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-key text-ninja-orange"></i> Ubah Password Akun
        </h2>

        @if($errors->any())
            <div role="alert" class="mb-4 p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('player.profile.password') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="curPwd" class="block text-xs font-semibold text-slate-300 mb-1.5">Password Saat Ini</label>
                <div class="relative">
                    <input id="curPwd" type="password" name="current_password" required class="input-ninja pr-10" placeholder="••••••••">
                    <button type="button" data-toggle-password="#curPwd" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300">
                        <i class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="newPwd" class="block text-xs font-semibold text-slate-300 mb-1.5">Password Baru</label>
                    <div class="relative">
                        <input id="newPwd" type="password" name="password" required minlength="4" class="input-ninja pr-10" placeholder="Min. 4 karakter">
                        <button type="button" data-toggle-password="#newPwd" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="newPwdConf" class="block text-xs font-semibold text-slate-300 mb-1.5">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <input id="newPwdConf" type="password" name="password_confirmation" required minlength="4" class="input-ninja pr-10" placeholder="Ulangi password baru">
                        <button type="button" data-toggle-password="#newPwdConf" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-ninja-primary text-xs py-2.5 px-6">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Password Baru
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

