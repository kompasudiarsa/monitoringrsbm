<!-- Jhon | 2026-12-04 11:33 WITA | TAMBAH: kontrak fitur dan prasyarat deployment update tanggal closing. -->
# Tools IT — Error Pasien Closing

- Akses web: sesi login aktif dengan room_ids berisi integer355 dari response.data.mapLoginUserToRuangan. Login ulang diperlukan setelah pembaruan kode login.
- GET /tools-it/error-pasien-closing membuka form. POST URL yang sama mencari RM persis (angka atau bertitik; nol depan tidak dihapus), 50registrasi/halaman.
- Query: profil1, registrasi aktif, tglclosing null, tglregistrasi <= hari ini WITA. Bukan khusus rawat inap dan bukan bukti otomatis adanya error.
- Tombol Update Tanggal membuka native dialog dengan identitas nomor registrasi, tanggal pulang, closing, dan tanggal registrasi baca-saja; alasan perubahan wajib. Tidak ada nilai tanggal closing default.
- POST /tools-it/error-pasien-closing/update memakai CSRF, middleware ruangan355, throttle10/menit dan grant terenkripsi15menit terikat sesi+aktor+snapshot. Browser tidak menentukan norec target.
- API-SIMRS: POST /api/service/tools-it/error-pasien-closing dan /update berada pada api.signature. Endpoint bersifat server-to-server, bukan URL publik pengguna. Body JSON dan path persis ditandatangani; redirect dan retry otomatis dinonaktifkan.
- Update hanya pd.tglpulang dan pd.tglclosing. Wajib registrasi <= pulang <= closing <= sekarang WITA. Tidak mengubah isclosing, billing, detail ruangan atau field lain.
- Row lock dan pemeriksaan snapshot menolak data yang telah berubah/closing. Audit lama+baru, aktor dan alasan disimpan di koneksi default database monitoring sebelum request API. Gagal insert audit tidak mengirim update. Status pending/unknown memerlukan pemeriksaan ulang, bukan retry otomatis; confirmed hanya setelah API menyatakan updated=true. Tidak ada transaksi atomik lintas dua aplikasi.

## Deployment

Perbarui kode monitoring dan API-SIMRS bersama. Pada aplikasi monitoring jalankan migrasi khusus berikut melalui prosedur deployment RS setelah memeriksa backup:

    php artisan migrate --path=database/migrations/2026_12_04_041600_create_tools_it_closing_audits_table.php

Migrasi belum dijalankan oleh Jhon. Tanpa tabel tools_it_closing_audits di monitoring, request update tidak dikirim. API tidak lagi menulis audit. Migrasi API lama menjadi no-op; tabel API yang sudah pernah dibuat tidak dihapus otomatis. Jangan rollback tabel audit setelah digunakan tanpa mengarsipkan audit sesuai prosedur RS.

## Verifikasi

Standalone tests: tools-it-access.php, tools-it-closing-client.php, tools-it-closing-grant.php pada monitoring; tools-it-closing.php dan tools-it-closing-update.php pada API. Fixture DB bukan database RS. UAT browser dan produksi belum diverifikasi.

UAT staging: akun tanpa355 URL langsung ditolak; akun355 membuka modal; batal tidak mengirim update; tanggal salah ditolak; simpan valid memperbarui tepat satu registrasi dan audit; row hilang dari daftar belumclosing setelah refresh; perubahan paralel/replay ditolak409; audit tidak tersedia tidak mengubah tanggal.
