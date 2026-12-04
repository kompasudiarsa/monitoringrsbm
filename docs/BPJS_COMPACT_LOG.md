<!-- Jhon | 2026-12-04 11:46 WITA | TAMBAH: kebijakan log ringkas baru dan batas operasional. -->
# Log BPJS ringkas

BPJSAntreanService dan BpjsVclaimService menulis melalui BpjsCompactLog, tetap menggunakan struktur tabel bpjs_antrean_logs existing. Tidak membutuhkan migrasi.

- Semua request yang sebelumnya dicatat tetap dicatat; frekuensi panggilan BPJS tidak berubah.
- raw_response baru bernilai NULL. decoded_response berisi ringkasan compact-v1: outcome, ukuran respons raw, tipe dan jumlah elemen; pada kegagalan ditambah SHA256 respons.
- request_payload hanya berisi mode ringkas dan jumlah field, bukan nilai payload. Query URL dibuang; segmen endpoint dinamis diganti {value}. Endpoint VClaim tetap berprefix [VCLAIM].
- metadata_code dan HTTP status dipertahankan. metadata_message adalah deskripsi generik; pesan upstream mentah yang dapat berisi identitas tidak disimpan.
- Sukses berarti HTTP2xx dan kode metadata200/201, bukan HTTP200 saja. Kode lain tetap failed_or_unknown tanpa mengubah hasil bisnis.
- Respons asli yang dikembalikan service dan proses dekripsi BPJS tidak berubah. Error penulisan log tidak menggagalkan panggilan bisnis, sama seperti sebelumnya.
- Tidak menghapus/meringkas baris lama, tidak menjadwalkan retensi, tidak VACUUM/OPTIMIZE dan tidak mengklaim ukuran10GB sudah berkurang.
- Setelah deploy kode monitoring (tiga service terkait), panggilan berikutnya memakai format baru. Worker proses panjang perlu dimuat ulang sesuai prosedur deployment existing bila ada.

Verifikasi: tests/Standalone/bpjs-compact-log.php memanggil dua writer asli dengan DBdummy, respons multi-megabyte, kode gagalHTTP200, field sensitifdummy, input tidak berubah dan DB log gagal. Uji ini bukan pengukuran ukuran database produksi. Rollback hanya kode service dari backup, bukan data.
