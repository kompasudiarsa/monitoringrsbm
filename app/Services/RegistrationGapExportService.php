<?php
namespace App\Services;
// Jhon | 2026-12-02 07:55 WITA | TAMBAH: ekspor gap registrasi terisolasi, seluruh halaman valid atau gagal tanpa file parsial.
class RegistrationGapExportService
{
    public function collectAll(callable $fetch,array $filters): array
    {
        $all=[];$seen=[];$expected=null;$size=50;
        for($page=1;$page<=50;$page++){
            $response=$fetch(array_merge($filters,['page'=>$page]));
            $data=$response['response'] ?? null;
            if((string)data_get($response,'metaData.code')!=='200' || !is_array($data) || !is_array($data['registrasi'] ?? null) || !is_int($data['total'] ?? null) || ($data['page'] ?? null)!==$page || ($data['per_page'] ?? null)!==$size)throw new \RuntimeException('Respons ekspor registrasi tidak lengkap.');
            if($expected===null){$expected=$data['total'];if($expected<0 || $expected>2500)throw new \RuntimeException('Ekspor maksimal 2.500 registrasi. Persempit periode lalu coba lagi.');}
            if($data['total']!==$expected)throw new \RuntimeException('Jumlah data berubah saat ekspor. Muat ulang lalu coba lagi.');
            $remaining=$expected-count($all);$need=min($size,$remaining);
            if(count($data['registrasi'])!==$need)throw new \RuntimeException('Halaman ekspor tidak lengkap.');
            foreach($data['registrasi'] as $row){$id=data_get($row,'norec');if(!is_scalar($id) || (string)$id==='' || isset($seen[(string)$id]))throw new \RuntimeException('Registrasi ekspor duplikat/tidak valid.');$seen[(string)$id]=true;$all[]=$row;}
            if(count($all)===$expected)return $all;
        }
        throw new \RuntimeException('Batas ekspor tercapai. Persempit periode.');
    }
    public function export(array $items,array $filters,string $format)
    {
        $headers=['No','No Registrasi','Tanggal Registrasi','No RM','Nama Pasien','Poli','Status Pelayanan'];$rows=[];
        foreach($items as $i=>$item)$rows[]=[$i+1,data_get($item,'noregistrasi',''),data_get($item,'tglregistrasi',''),data_get($item,'nocm',''),data_get($item,'namapasien',''),data_get($item,'namaruangan',''),data_get($item,'registrasi_status.label','Belum tersedia')];
        $title=$filters['mode']==='TANPA_RESERVASI'?'Registrasi Tanpa Reservasi':'Registrasi Tanpa Surat Kontrol SIMRS';
        if($format==='print')return response()->view('bpjs-antrean.registrasi-tanpa-dokumen-print',compact('headers','rows','filters','title'))->header('Cache-Control','private, no-store');
        return response()->streamDownload(function()use($headers,$rows,$filters,$title){
            $xml=static function($v){$v=preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',(string)$v);return htmlspecialchars($v ?? '',ENT_XML1|ENT_QUOTES,'UTF-8');};
            echo '<?xml version="1.0" encoding="UTF-8"?><?mso-application progid="Excel.Sheet"?><Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Registrasi"><Table>';
            foreach(array_merge([[$title],['Tanggal Registrasi',$filters['dari'],$filters['sampai']],['Jumlah',count($rows)],$headers],$rows) as $row){echo '<Row>';foreach($row as $v)echo '<Cell><Data ss:Type="String">'.$xml($v).'</Data></Cell>';echo '</Row>';}
            echo '</Table></Worksheet></Workbook>';
        },'Registrasi-'.$filters['mode'].'-'.$filters['dari'].'-'.$filters['sampai'].'.xml',['Content-Type'=>'application/vnd.ms-excel; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
