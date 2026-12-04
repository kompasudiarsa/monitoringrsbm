<?php
// Jhon | 2026-12-04 11:46 WITA | TAMBAH: kedua writer asli, respons besar, privasi dan log gagal tanpa koneksi database/BPJS.
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=new Illuminate\Container\Container;Illuminate\Container\Container::setInstance($app);Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$recorder=new class {public $rows=[];public $fail=false;public function table($name){if($name!=='bpjs_antrean_logs')throw new Exception('table');return $this;}public function insert($row){if($this->fail)throw new RuntimeException('dummy DB fail');$this->rows[]=$row;return true;}};
Illuminate\Support\Facades\DB::swap($recorder);
$n=0;$check=function($ok,$label)use(&$n){if(!$ok)throw new Exception($label);$n++;};
$raw=str_repeat('DUMMY_SENSITIVE_RESPONSE',250000);
foreach ([App\Services\BpjsAntreanService::class,App\Services\BpjsVclaimService::class] as $class) {
    $instance=(new ReflectionClass($class))->newInstanceWithoutConstructor();
    $method=new ReflectionMethod($class,'writeLog');$method->setAccessible(true);
    $meta=$class===App\Services\BpjsVclaimService::class?'metaData':'metadata';
    $decoded=[$meta=>['code'=>200,'message'=>'DUMMY_PATIENT_1234567890123'],'response'=>['list'=>[['nocm'=>'00.00.01','namapasien'=>'DUMMY_PATIENT']],'raw_large'=>$raw]];
    $before=$decoded;
    $method->invoke($instance,'GET','/antrean/pendaftaran/kodebooking/DUMMYBOOKING123?token=DUMMY_SECRET',['token'=>'DUMMY_SECRET','nocm'=>'00.00.01'],200,$raw,$decoded,microtime(true));
    $row=end($recorder->rows);$summary=json_decode($row['decoded_response'],true);
    $check($row['raw_response']===null,'No raw response duplicate');
    $check(strlen(json_encode($row))<1500,'Bounded log for multi-megabyte response');
    $check(strpos(json_encode($row),'DUMMY_SECRET')===false && strpos(json_encode($row),'DUMMY_PATIENT')===false && strpos($row['endpoint'],'DUMMYBOOKING')===false,'No payload/endpoint/metadata identity');
    $check($summary['raw_bytes']===strlen($raw) && $summary['response_items']===1 && $summary['outcome']==='success','Useful summary');
    $check($decoded===$before,'Business response unmodified');
    $method->invoke($instance,'GET','/SEP/1234567890123456789',[],200,$raw,[$meta=>['code'=>'500','message'=>$raw]],microtime(true));
    $row=end($recorder->rows);$summary=json_decode($row['decoded_response'],true);
    $check($summary['outcome']==='failed_or_unknown' && $summary['response_sha256']===hash('sha256',$raw),'HTTP200 business failure preserved');
    $check(strlen(json_encode($row))<1500 && $row['metadata_code']==='500','Failure bounded');
    $recorder->fail=true;$method->invoke($instance,'GET','/antrean/aktif',[],503,'ERROR',[],microtime(true));$check(true,'DB logging failure does not throw');$recorder->fail=false;
}
$record=App\Services\BpjsCompactLog::record('GET','/test',[],null,'NOT JSON',[],microtime(true));$check(json_decode($record['decoded_response'],true)['outcome']==='failed_or_unknown','Missing status is not success');
echo "PASS $n compact logging checks (both real writers, dummy DB)\n";
