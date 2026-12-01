{{-- Jhon | 2026-11-23 20:48 WITA | UBAH: login responsif dengan CAPTCHA lokal dan tampilan biru-hijau. --}}
{{-- Jhon | 2026-11-23 20:51 WITA | UBAH: judul tab login Dashboard Monitoring. --}}
@extends('layouts.app', ['title' => 'Dashboard Monitoring'])
@section('content')
<style>
/* Jhon | 2026-11-30 23:21 WITA | UBAH: login mobile-first, aman saat keyboard terbuka, tanpa perubahan autentikasi/CAPTCHA. */
.login-shell,.login-shell *{box-sizing:border-box}
.login-shell{min-height:100vh;min-height:100svh;display:flex;align-items:center;justify-content:center;padding:40px 20px;background:radial-gradient(ellipse at 10% 0%,#dbeafe,transparent 55%),radial-gradient(ellipse at 100% 100%,#ccfbf1,transparent 50%),#f8fafc}
.login-card{width:100%;max-width:440px;min-width:0;background:#fff;padding:36px;border-radius:26px;box-shadow:0 20px 65px #0f172a12;border:1px solid #e2e8f0}
.login-mark{width:52px;height:52px;display:grid;place-items:center;border-radius:16px;background:linear-gradient(135deg,#0284c7,#0f766e);box-shadow:0 8px 20px #0284c726;color:#fff;font-size:32px;font-weight:600;margin-bottom:22px}
.login-card h1{font-size:clamp(23px,5vw,28px);line-height:1.2;letter-spacing:-.7px;margin:0 0 10px;color:#0f172a}
.login-card p{color:#64748b;font-size:14px;line-height:1.65;margin:0 0 24px}
.login-card label{display:block;font-weight:700;font-size:13px;color:#334155;margin-top:19px}
.login-card input:not([type=hidden]){display:block;width:100%;min-width:0;min-height:50px;padding:12px 14px;margin-top:8px;border:1px solid #cbd5e1;border-radius:12px;font:inherit;font-size:16px;color:#0f172a;background:#fff;transition:border-color .15s,box-shadow .15s}
.login-card input:focus{outline:none;border-color:#0284c7;box-shadow:0 0 0 4px #e0f2fe}
.login-captcha{background:#f8fafc;border:1px solid #e2e8f0;padding:16px;border-radius:14px;margin-top:22px}.login-captcha label{margin:0;line-height:1.5}
.login-submit{width:100%;min-height:50px;padding:14px;background:linear-gradient(110deg,#0369a1,#0f766e);color:#fff;border:0;border-radius:12px;margin-top:24px;font:inherit;font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 6px 16px #0369a124}.login-submit:hover{filter:brightness(.95)}.login-submit:focus-visible{outline:3px solid #38bdf8;outline-offset:3px}
.login-error{color:#991b1b;background:#fef2f2;border:1px solid #fecaca;padding:12px 14px;border-radius:12px;font-size:14px;line-height:1.5;overflow-wrap:anywhere;margin-bottom:16px}
.login-card .login-note{font-size:12px;text-align:center;margin:22px 0 0;color:#64748b}
@media(max-width:480px){.login-shell{padding:24px 16px;padding-top:max(24px,env(safe-area-inset-top));padding-bottom:max(24px,env(safe-area-inset-bottom))}.login-card{padding:28px 22px;border-radius:22px}.login-mark{margin-bottom:20px}.login-card p{margin-bottom:20px}}
@media(max-height:650px){.login-shell{align-items:flex-start;padding-top:20px;padding-bottom:20px}}
@media(prefers-reduced-motion:reduce){.login-card input{transition:none}}
</style>
<div class="login-shell"><main class="login-card">
    <div class="login-mark" aria-hidden="true">+</div>
    {{-- Jhon | 2026-11-23 20:51 WITA | UBAH: judul utama halaman login sesuai permintaan. --}}
    <h1>Dashboard Monitoring</h1><p>Selamat datang. Masuk menggunakan akun SIMRS Anda.</p>
    @if ($errors->any())<div role="alert" class="login-error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('monitoring.login') }}">
        @csrf
        <label for="namaUser">Nama pengguna</label>
        <input id="namaUser" name="namaUser" value="{{ old('namaUser') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="150">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required maxlength="512">
        <div class="login-captcha">
            <input type="hidden" name="captcha_id" value="{{ $challengeId }}">
            <label for="captcha">Verifikasi: berapa {{ $question }}?</label>
            <input id="captcha" name="captcha" inputmode="numeric" autocomplete="off" required pattern="[0-9]{1,3}" maxlength="3" placeholder="Jawaban">
        </div>
        <button type="submit" class="login-submit">Masuk</button>
    </form>
    <p class="login-note">Sesi berakhir setelah 30 menit tanpa aktivitas.</p>
</main></div>
@endsection
