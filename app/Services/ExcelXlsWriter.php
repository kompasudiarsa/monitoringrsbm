<?php
namespace App\Services;
// Jhon | 2026-12-02 09:56 WITA | TAMBAH: BIFF8/OLE XLS asli via PEAR, semua nilai teks eksplisit (nomor nol depan/formula aman).
class ExcelXlsWriter
{
    public function binary(array $rows): string
    {
        if(count($rows)>65536)throw new \RuntimeException('Format XLS maksimal 65.536 baris termasuk judul. Persempit periode laporan.');
        $previous=get_include_path();$path=dirname(__DIR__).'/Support/XlsVendor';$file=tempnam(sys_get_temp_dir(),'jhon-xls-');
        if($file===false)throw new \RuntimeException('Berkas sementara Excel tidak dapat dibuat.');
        try{
            set_include_path($path.PATH_SEPARATOR.$previous);
            require_once $path.'/Spreadsheet/Excel/Writer.php';
            $book=new \Spreadsheet_Excel_Writer($file);$book->setVersion(8);
            $sheet=$book->addWorksheet('Laporan');
            if(\PEAR::isError($sheet))throw new \RuntimeException('Lembar Excel gagal dibuat.');
            $sheet->setInputEncoding('UTF-8');$sheet->setColumn(0,0,8);$sheet->setColumn(1,20,24);
            foreach($rows as $r=>$row){if(count($row)>256)throw new \RuntimeException('Kolom laporan melebihi batas XLS.');foreach(array_values($row) as $col=>$value){
                $text=(string)($value ?? '');
                if(mb_strlen($text,'UTF-8')>32767)throw new \RuntimeException('Teks sel melebihi batas XLS.');
                $result=$sheet->writeString($r,$col,$text);
                if(\PEAR::isError($result) || (is_int($result) && $result<0))throw new \RuntimeException('Nilai laporan gagal ditulis ke Excel.');
            }}
            if(\PEAR::isError($book->close()))throw new \RuntimeException('Berkas Excel gagal diselesaikan.');
            $binary=file_get_contents($file);
            if($binary===false || substr($binary,0,8)!==hex2bin('D0CF11E0A1B11AE1'))throw new \RuntimeException('Format berkas Excel tidak valid.');
            return $binary;
        }finally{set_include_path($previous);if(is_file($file))unlink($file);}
    }
    public function download(array $rows,string $filename)
    {
        $binary=$this->binary($rows);
        return response()->streamDownload(function()use($binary){echo $binary;},$filename,['Content-Type'=>'application/vnd.ms-excel','Cache-Control'=>'private, no-store']);
    }
}
