<!-- Jhon | 2026-11-29 12:19 WITA | UBAH: status historis sesudah rollback. -->
> NONAKTIF: Implementasi juknis dibatalkan atas permintaan Pasek. RL3.2 kembali ke cadangan sebelum juknis, termasuk saldo komponen sebelumnya. Isi di bawah adalah riwayat, bukan kondisi aktif. Cadangan rollback: `/tmp/rl32-rollback-before-juknis-20261129T121932`.

# Status RL3.2 Juknis SIRS 6.3

<!-- Jhon | 2026-11-29 09:28 WITA | UBAH: status implementasi sumber menggantikan catatan parsial 09:10. -->
Kode sumber telah diperbarui: API-SIMRS `docs/RL32_JUKNIS_63.md` menjelaskan kontrak dan pengujian.

- Kalkulator sumber kini berdasarkan episode lintas bulan dan sensus per tanggal/layanan terakhir, bukan tanggal registrasi dalam bulan atau registrasi tanggal 1 sebagai pasien awal.
- Monitoring hanya memvalidasi dan membandingkan saldo/HP; tidak lagi mengganti nilai API dengan hasil rumus lokal.
- Periode satu bulan kalender; bulan berjalan diberi status sementara.
- Kelas/kematian tidak lengkap, konflik episode, mapping kosong/ambigu dan snapshot bed belum valid tidak diberi angka perkiraan.
- Baris TOTAL dan nilai null dipertahankan pada tampilan, cetak dan CSV.
- Alokasi bed awal bulan membutuhkan snapshot sumber/SK aktual; tidak dibuat dari bed aktif saat ini. Impor memakai command privat API `rl32:import-bed-snapshot`.
- Penanda versi API `RL32-JUKNIS-6.3-1`; respons lama diperingatkan.

69 assertion dummy telah dieksekusi (42 kalkulator/snapshot/mapping + 15 adapter/impor + 12 validator/render), PHP 8.5.12 WebAssembly terisolasi. Parser target 7.3 juga diperiksa. Ini bukan uji PostgreSQL atau PHP/Laragon RS.

Belum ada snapshot SK aktual yang diberikan atau verifikasi angka/database RS. Implementasi kode bukan pengesahan pelaporan. Sebelum penggunaan resmi, cocokkan sensus, kontinuitas saldo antarbulan, mapping dan SK, lalu lakukan UAT di runtime RS.
Cadangan `/tmp/rl32-juknis-backup/`; tidak ada perubahan data pasien, konfigurasi layanan atau pengiriman eksternal.
