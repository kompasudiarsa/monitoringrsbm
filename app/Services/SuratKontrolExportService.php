<?php
namespace App\Services;
// Jhon | 2026-11-27 16:07 WITA | TAMBAH: ekspor Excel SpreadsheetML bertipe teks serta halaman cetak/PDF, tanpa identitas token/session.
class SuratKontrolExportService
{
    public function export($items, array $filters, string $format)
    {
        $headers=['No','Status','Verifikasi','Surat Kontrol BPJS (Verifikasi)','Permasalahan','Keterangan','No SEP Asal','No Surat Kontrol SIMRS','Poli','No RM','Nama Pasien','No BPJS','No Reservasi','Tanggal Reservasi','Tanggal Input','Dokter','No Antrean'];
        $rows=[];
        foreach ($items->values() as $index=>$item) {
            $verified=$item['verification_saved'] ?? null;
            // Jhon | 2026-11-27 16:42 WITA | UBAH: label kategori baru untuk Excel/cetak.
            $problem=['rujukan'=>'Rujukan','sep'=>'SEP','jadwal_poli'=>'Jadwal Poli','kontrol_internal'=>'Kontrol Internal','lainnya'=>'Lainnya','rujukan_habis'=>'Rujukan Habis','rujuk_internal'=>'Rujuk Internal'][$item['verification_problem'] ?? ''] ?? '';
            $answer=['ada'=>'Ada','tidak'=>'Tidak'][$item['verification_bpjs'] ?? ''] ?? '';
            $rows[] = [$index+1,$item['status_label'] ?? '',$verified === null ? 'Belum terbaca' : ($verified ? 'Sudah diverifikasi' : 'Belum diverifikasi'),$answer,$problem,$item['verification_note'] ?? '',$item['sep_simrs'] ?? '',$item['nosurat_simrs'] ?? '',$item['poli'] ?? '',$item['nocm'] ?? '',$item['namapasien'] ?? '',$item['nobpjs'] ?? '',$item['noreservasi'] ?? '',$item['tanggalreservasi_tampilan'] ?? '',$item['tanggalinput_tampilan'] ?? '',$item['dokter'] ?? '',$item['noantrianpoli'] ?? ''];
        }
        if ($format === 'print') return response()->view('bpjs-antrean.surat-kontrol-print',compact('headers','rows','filters'))->header('Cache-Control','private, no-store');
        // Jhon | 2026-12-02 09:57 WITA | UBAH: unduh BIFF8 .xls asli; proyeksi data/cabang cetak tetap.
        return (new ExcelXlsWriter)->download(
            array_merge([['Monitoring Surat Kontrol'],['Periode',$filters['dari'],$filters['sampai']],['Filter Status',$filters['status']],$headers],$rows),
            'Surat-Kontrol-'.$filters['dari'].'-'.$filters['sampai'].'.xls'
        );
    }
}
