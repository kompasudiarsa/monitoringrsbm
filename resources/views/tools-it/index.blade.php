{{-- Jhon | 2026-12-04 11:13 WITA | UBAH: harmonisasi menu Tools IT dengan hierarki judul dan kartu dashboard, fungsi/akses tetap. --}}
@extends('layouts.app', ['title' => 'Tools IT'])
@section('content')
@include('tools-it.styles')
<main class="tools-it">
    <a class="it-back" href="{{ route('menu') }}">← Dashboard Monitoring</a>
    <header class="it-header">
        <span class="it-eyebrow">PENGELOLAAN SIMRS</span>
        <h1>Tools IT</h1>
        <p>Pengecekan dan penanganan permasalahan data SIMRS.</p>
    </header>
    <div class="it-grid" aria-label="Daftar alat IT">
        <a href="{{ route('tools-it.closing') }}" class="it-card">
            <span class="it-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span>
            <h2>Error Pasien Closing</h2>
            <p>Penanganan masalah closing pada pelayanan pasien SIMRS.</p>
            <div class="it-footer"><span>Buka menu</span><span class="it-arrow" aria-hidden="true">→</span></div>
        </a>
    </div>
</main>
@endsection
