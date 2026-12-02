<?php
// Jhon | 2026-12-02 09:59 WITA | TAMBAH: kedua ekspor menghasilkan XLS OLE, seluruh nilai teks.
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=new Illuminate\Container\Container;Illuminate\Container\Container::setInstance($app);
$app->instance(Illuminate\Contracts\Routing\ResponseFactory::class,new class {public function streamDownload($cb,$name,$headers){$headers['Content-Disposition']='attachment; filename="'.$name.'"';return new Symfony\Component\HttpFoundation\StreamedResponse($cb,200,$headers);}});
$writer=new App\Services\ExcelXlsWriter;$before=get_include_path();$fixture=[['No RM','Nama','Catatan'],['0000123','Pasek é漢字','=1+1'],['0002','<tag> & data',str_repeat('a',1000)]];
file_put_contents('/tmp/xls-unicode-fixture.xls',$writer->binary($fixture));if(get_include_path()!==$before)throw new Exception('Include path leaked');
$filters=['dari'=>'2026-12-01','sampai'=>'2026-12-01','status'=>'ALL','mode'=>'TANPA_SURAT'];
$row=['norec'=>'dummy-1','noregistrasi'=>'REG-001','nocm'=>'0000123','namapasien'=>'Fixture é漢字','status_label'=>'Ada','poli'=>'POLI A','namaruangan'=>'POLI A','registrasi_status'=>['label'=>'Sudah Closing']];
foreach(['surkon'=>new App\Services\SuratKontrolExportService,'registrasi'=>new App\Services\RegistrationGapExportService] as $name=>$service){$items=$name==='surkon'?collect([$row]):[$row];$response=$service->export($items,$filters,'excel');ob_start();$response->sendContent();$binary=ob_get_clean();if(substr($binary,0,8)!==hex2bin('D0CF11E0A1B11AE1'))throw new Exception('Not XLS');if(strpos($response->headers->get('Content-Disposition'),'.xls"')===false)throw new Exception('Wrong filename');if($response->headers->get('Content-Type')!=='application/vnd.ms-excel')throw new Exception('Wrong MIME');file_put_contents('/tmp/'.$name.'-real-xls-fixture.xls',$binary);}
$failed=false;try{$writer->binary(array_fill(0,65537,[]));}catch(RuntimeException $e){$failed=true;}if(!$failed)throw new Exception('Row overflow not rejected');
echo "Both downloads OLE XLS, MIME/filename verified, include path restored and row limit checked\n";
