{{-- Jhon | 2026-11-30 23:31 WITA | TAMBAH: mode registrasi RJ BPJS terpisah dari laporan surat, tanpa aksi tulis atau status BPJS. --}}
@extends('layouts.app', ['title'=>'Registrasi Tanpa Reservasi / Surat Kontrol'])
@section('content')
<style>
.gap-page{max-width:1400px;margin:auto;padding:24px;color:#0f172a}.gap-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:22px;margin-bottom:18px}.gap-page h1{font-size:24px;margin:0 0 10px}.gap-page p{font-size:14px;line-height:1.6;color:#475569}.gap-form{display:flex;flex-wrap:wrap;align-items:end;gap:14px}.gap-form label{display:grid;gap:7px;font-size:13px;font-weight:700;flex:1;min-width:170px}.gap-form input,.gap-form select{min-height:44px;border:1px solid #cbd5e1;border-radius:10px;padding:10px;font-size:16px;width:100%}.gap-page button,.gap-link{display:inline-block;background:#0369a1;color:#fff;border:0;border-radius:10px;padding:13px 16px;text-decoration:none;font-size:14px}.gap-table{overflow:auto}.gap-table table{width:100%;border-collapse:collapse;font-size:13px}.gap-table th,.gap-table td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0;white-space:nowrap}.gap-table th{background:#f0f9ff}.gap-alert{padding:14px;background:#fff7ed;border:1px solid #fed7aa;border-radius:10px}.gap-nav{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:18px}@media(max-width:600px){.gap-page{padding:14px}.gap-card{padding:16px}.gap-page h1{font-size:21px}.gap-form>*{width:100%;flex-basis:100%}}
</style>
<main class="gap-page">
<div class="gap-card"><h1>Registrasi tanpa reservasi / surat kontrol</h1>
<p>Rawat jalan BPJS · Periode memakai <strong>tanggal registrasi</strong> (maksimal 31 hari). Pencocokan menggunakan nocmfk dan tanggal input pada hari registrasi, bukan nama pasien. Status pelayanan adalah status terkini.</p>
<form class="gap-form" method="GET" action="{{ route('bpjs-antrean.registrasi-tanpa-dokumen') }}">
<label>Jenis Pemeriksaan<select name="mode_registrasi"><option value="TANPA_RESERVASI" {{ $filters['mode']==='TANPA_RESERVASI'?'selected':'' }}>Registrasi tanpa reservasi</option><option value="TANPA_SURAT" {{ $filters['mode']==='TANPA_SURAT'?'selected':'' }}>Registrasi tanpa surat kontrol SIMRS</option></select></label>
<label>Tanggal Registrasi Awal<input type="date" name="dari" value="{{ $filters['dari'] }}" required></label><label>Tanggal Registrasi Akhir<input type="date" name="sampai" value="{{ $filters['sampai'] }}" required></label><button type="submit">Tampilkan</button>
</form><p>“Tanpa surat kontrol” berarti tidak ditemukan nomor surat pada SIMRS untuk pasangan pasien/tanggal tersebut; <strong>bukan bukti surat tidak ada di BPJS</strong>. Filter status surat, closing, poli dan pengecualian dari mode lama tidak diterapkan di mode ini. Pasien tanpa reservasi dapat juga masuk kelompok tanpa surat kontrol.</p><a href="{{ route('bpjs-antrean.menu') }}">Kembali ke Menu</a> · <a href="{{ route('bpjs-antrean.cek-surat-kontrol') }}">Buka laporan surat kontrol</a></div>
@if($error)<div class="gap-alert" role="alert">{{ $error }}</div>@else
<div class="gap-card"><strong>{{ number_format($total) }} registrasi sesuai mode/periode</strong><p>50 registrasi per halaman. Data sumber tidak diubah.</p><div class="gap-table"><table><thead><tr><th>No</th><th>No Registrasi</th><th>Tanggal Registrasi</th><th>No RM</th><th>Nama Pasien</th><th>Poli</th><th>Status Pelayanan</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ ((int)$filters['page']-1)*$perPage+$loop->iteration }}</td><td>{{ $row['noregistrasi'] ?? '-' }}</td><td>{{ $row['tglregistrasi'] ?? '-' }}</td><td>{{ $row['nocm'] ?? '-' }}</td><td>{{ $row['namapasien'] ?? '-' }}</td><td>{{ $row['namaruangan'] ?? '-' }}</td><td>{{ data_get($row,'registrasi_status.label','Belum tersedia') }}</td></tr>@empty<tr><td colspan="7">Tidak ada registrasi sesuai mode dan periode ini.</td></tr>@endforelse
</tbody></table></div><nav class="gap-nav" aria-label="Halaman registrasi">
@if((int)$filters['page']>1)<a class="gap-link" href="{{ route('bpjs-antrean.registrasi-tanpa-dokumen',['mode_registrasi'=>$filters['mode'],'dari'=>$filters['dari'],'sampai'=>$filters['sampai'],'page'=>(int)$filters['page']-1]) }}">Sebelumnya</a>@endif
<span>Halaman {{ (int)$filters['page'] }}</span>
@if((int)$filters['page']*$perPage<$total)<a class="gap-link" href="{{ route('bpjs-antrean.registrasi-tanpa-dokumen',['mode_registrasi'=>$filters['mode'],'dari'=>$filters['dari'],'sampai'=>$filters['sampai'],'page'=>(int)$filters['page']+1]) }}">Berikutnya</a>@endif
</nav></div>@endif
</main>
@endsection
