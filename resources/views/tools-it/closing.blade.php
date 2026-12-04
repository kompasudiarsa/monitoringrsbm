{{-- Jhon | 2026-12-04 11:13 WITA | UBAH: selaraskan halaman closing dengan menu Tools IT tanpa mengaktifkan operasi data. --}}
@extends('layouts.app', ['title' => 'Error Pasien Closing'])
@section('content')
@include('tools-it.styles')
<main class="tools-it">
    <a class="it-back" href="{{ route('tools-it.index') }}">← Tools IT</a>
    <header class="it-header">
        <span class="it-eyebrow">TOOLS IT</span>
        <h1>Error Pasien Closing</h1>
        <p>Penanganan masalah closing pada pelayanan pasien SIMRS.</p>
    </header>
    {{-- Jhon | 2026-12-04 11:23 WITA | UBAH: form RM dan daftar registrasi aktif belum closing, pencarian baca-saja. --}}
    <section class="it-panel">
        {{-- Jhon | 2026-12-04 11:33 WITA | TAMBAH: pesan hanya setelah API mengonfirmasi penyimpanan. --}}
        @if(session('tools_it_success'))<p role="status" style="color:#047857">{{ session('tools_it_success') }}</p>@endif
        <h2>Cek registrasi belum closing</h2>
        <p>Registrasi aktif dengan tanggal closing kosong dan tanggal registrasi sampai hari ini (WITA). Hasil ini tidak otomatis berarti terjadi error.</p>
        <form id="closing-search" method="POST" action="{{ route('tools-it.closing.search') }}" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
            @csrf
            <div style="flex:1;min-width:200px"><label for="closing-nocm" style="display:block;margin-bottom:8px">No. Rekam Medis</label>
            <input id="closing-nocm" name="nocm" value="{{ $nocm ?? old('nocm', '') }}" inputmode="decimal" pattern="[0-9]+(\.[0-9]+)*" placeholder="Contoh: 22.74.49" maxlength="30" required autocomplete="off" style="width:100%;min-height:44px;padding:12px;border:1px solid #cbd5e1;border-radius:10px"></div>
            <button type="submit" style="min-height:44px;padding:12px 22px;border:0;border-radius:10px;background:#0284c7;color:#fff;font-weight:700;cursor:pointer">Cari data</button>
        </form>
        @if($errors->any())<p role="alert" style="color:#b91c1c">{{ $errors->first() }}</p>@endif
        @if(!empty($lookupError))<p role="alert" style="color:#b91c1c">{{ $lookupError }}</p>@endif
        @if(isset($result) && is_array($result))
            <h2 style="margin-top:28px">Hasil: {{ $result['total'] }} registrasi</h2>
            @if(count($result['data']) === 0)
                <p>Tidak ada registrasi yang memenuhi kriteria untuk No. Rekam Medis ini.</p>
            @else
                <div style="overflow-x:auto;margin-top:16px">
                <table style="border-collapse:collapse;width:100%;font-size:14px;white-space:nowrap">
                    <thead><tr style="background:#f0f9ff;text-align:left"><th style="padding:12px">No.</th><th>No. RM</th><th>Nama pasien</th><th>No. registrasi</th><th>Jenis pelayanan</th><th>Ruangan terakhir</th><th>Tanggal registrasi</th><th>Tanggal pulang</th><th>Closing</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach($result['data'] as $index => $row)
                        <tr style="border-bottom:1px solid #e2e8f0"><td style="padding:12px">{{ ($result['page']-1)*$result['per_page']+$index+1 }}</td><td>{{ $row['nocm'] ?? '—' }}</td><td style="padding:12px">{{ $row['namapasien'] ?? '—' }}</td><td>{{ $row['noregistrasi'] ?? '—' }}</td><td style="padding:12px">{{ $row['jenis_pelayanan'] ?? 'Belum tersedia' }}</td><td>{{ $row['namaruangan'] ?? '—' }}</td><td style="padding:12px">{{ $row['tglregistrasi'] ?? '—' }}</td><td>{{ $row['tglpulang'] ?? '—' }}</td><td style="padding:12px">Belum closing</td><td>
                            @if(!empty($row['edit_token']))
                            <button type="button" class="closing-edit" data-token="{{ $row['edit_token'] }}" data-registration="{{ $row['noregistrasi'] ?? '' }}" data-pulang="{{ $row['tglpulang'] ?? '' }}" data-masuk="{{ $row['tglregistrasi'] ?? '' }}" style="padding:9px 14px;border:1px solid #bae6fd;border-radius:8px;background:#f0f9ff;color:#0369a1;cursor:pointer">Ubah Tanggal</button>
                            @endif
                        </td></tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            @endif
            @if($result['total'] > $result['per_page'])
                <div style="display:flex;gap:12px;margin-top:20px;align-items:center;flex-wrap:wrap">
                <span>Halaman {{ $result['page'] }} / {{ max(1, (int) ceil($result['total']/$result['per_page'])) }}</span>
                @foreach([-1 => 'Sebelumnya', 1 => 'Berikutnya'] as $step => $label)
                    @if($result['page']+$step > 0 && ($result['page']+$step-1)*$result['per_page'] < $result['total'])
                    <form method="POST" action="{{ route('tools-it.closing.search') }}">@csrf<input type="hidden" name="nocm" value="{{ $nocm }}"><input type="hidden" name="page" value="{{ $result['page']+$step }}"><button type="submit" style="padding:10px 16px;border:1px solid #bae6fd;border-radius:8px;background:#f0f9ff;cursor:pointer">{{ $label }}</button></form>
                    @endif
                @endforeach
                </div>
            @endif
        @endif
    </section>
</main>
{{-- Jhon | 2026-12-04 11:33 WITA | TAMBAH: modal tanggal per registrasi, WITA eksplisit, tidak mengisi tanggal baru secara otomatis. --}}
<dialog id="closing-edit-modal" class="shared-status-modal" aria-labelledby="closing-edit-title">
    <div class="shared-status-header"><h2 id="closing-edit-title">Ubah Tanggal Pulang &amp; Closing</h2><button type="button" id="closing-edit-dismiss" aria-label="Tutup">×</button></div>
    <form id="closing-edit-form" class="shared-status-body" action="{{ route('tools-it.closing.update') }}" method="POST">
        @csrf<input type="hidden" name="edit_token" id="closing-edit-token">
        <p id="closing-edit-registration"></p>
        {{-- Jhon | 2026-12-04 11:38 WITA | TAMBAH: tanggal registrasi acuan ditampilkan baca-saja dalam modal. --}}
        <p id="closing-edit-masuk"></p>
        <p>Tanggal dan jam menggunakan WITA. Perubahan disimpan pada registrasi yang dipilih.</p>
        <label for="closing-edit-pulang">Tanggal pulang (WITA)</label>
        <input id="closing-edit-pulang" name="tglpulang" type="datetime-local" step="1" required style="display:block;width:100%;padding:12px;margin:8px 0 18px;border:1px solid #cbd5e1;border-radius:8px">
        <label for="closing-edit-closing">Tanggal closing (WITA)</label>
        <input id="closing-edit-closing" name="tglclosing" type="datetime-local" step="1" required style="display:block;width:100%;padding:12px;margin:8px 0 18px;border:1px solid #cbd5e1;border-radius:8px">
        {{-- Jhon | 2026-12-04 11:38 WITA | UBAH: isian alasan dihapus sesuai permintaan; audit teknis tetap server-side. --}}
        <p id="closing-edit-feedback" role="status" style="color:#b91c1c"></p>
        <button type="submit" id="closing-edit-save" style="padding:12px 20px;border:0;border-radius:10px;background:#0284c7;color:white;font-weight:700;cursor:pointer">Simpan Perubahan</button>
    </form>
</dialog>
<script>
// Jhon | 2026-12-04 11:33 WITA | TAMBAH: native dialog, submit satu kali; kegagalan tidak menampilkan sukses atau retry otomatis.
(function () {
    const modal = document.getElementById('closing-edit-modal'), form = document.getElementById('closing-edit-form');
    const feedback = document.getElementById('closing-edit-feedback'), save = document.getElementById('closing-edit-save');
    let busy = false;
    document.querySelectorAll('.closing-edit').forEach(button => button.addEventListener('click', function () {
        form.reset(); feedback.textContent = ''; save.disabled = false;
        document.getElementById('closing-edit-token').value = button.dataset.token;
        document.getElementById('closing-edit-registration').textContent = 'No. registrasi: ' + button.dataset.registration;
        document.getElementById('closing-edit-masuk').textContent = 'Tanggal registrasi (WITA): ' + (button.dataset.masuk || '—');
        const pulang = document.getElementById('closing-edit-pulang'), closing = document.getElementById('closing-edit-closing');
        pulang.value = (button.dataset.pulang || '').replace(' ', 'T');
        pulang.min = closing.min = (button.dataset.masuk || '').replace(' ', 'T');
        modal.showModal();
    }));
    document.getElementById('closing-edit-dismiss').addEventListener('click', () => { if (!busy) modal.close(); });
    modal.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    form.addEventListener('submit', async function (event) {
        event.preventDefault(); if (busy || !form.reportValidity()) return;
        busy = true; save.disabled = true; feedback.textContent = 'Menyimpan perubahan…';
        try {
            const response = await fetch(form.action, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json'}, body:new FormData(form)});
            let data; try { data = await response.json(); } catch (_) { throw new Error('Respons belum dapat dibaca. Cari ulang data untuk memeriksa status penyimpanan.'); }
            if (!response.ok || data.updated !== true) throw new Error(data.message || 'Perubahan belum tersimpan.');
            feedback.style.color = '#047857'; feedback.textContent = data.message;
            document.getElementById('closing-search').submit();
        } catch (error) { feedback.style.color = '#b91c1c'; feedback.textContent = error.message || 'Koneksi terputus. Cari ulang sebelum mencoba lagi.'; }
        finally { busy = false; save.disabled = false; }
    });
})();
</script>
@endsection
