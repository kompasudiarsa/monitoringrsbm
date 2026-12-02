<?php
// Jhon | 2026-12-02 07:55 WITA | TAMBAH: seluruh halaman, XML aman dan penolakan ekspor parsial dengan fixture.
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=new Illuminate\Container\Container;Illuminate\Container\Container::setInstance($app);
$app->instance(Illuminate\Contracts\Routing\ResponseFactory::class,new class {
 public function streamDownload($callback,$name,$headers){$headers['Content-Disposition']='attachment; filename="'.$name.'"';return new Symfony\Component\HttpFoundation\StreamedResponse($callback,200,$headers);}
});
$s=new App\Services\RegistrationGapExportService;$filters=['mode'=>'TANPA_SURAT','dari'=>'2026-11-01','sampai'=>'2026-11-30','page'=>8];$n=0;$check=function($ok,$label)use(&$n){if(!$ok)throw new Exception($label);$n++;};
$fixture=function($q){$page=$q['page'];$rows=[];for($i=($page-1)*50+1;$i<=min($page*50,51);$i++)$rows[]=['norec'=>'dummy-'.$i,'noregistrasi'=>'REG-'.$i,'nocm'=>'0001','namapasien'=>$i===51?'=DUMMY<&>':'Fixture','registrasi_status'=>['label'=>'Sudah Closing']];return ['metaData'=>['code'=>200],'response'=>['total'=>51,'page'=>$page,'per_page'=>50,'registrasi'=>$rows]];};
$pages=[];$items=$s->collectAll(function($q)use($fixture,&$pages){$pages[]=$q['page'];return $fixture($q);},$filters);$check(count($items)===51 && $pages===[1,2],'All pages, not active page');
$r=$s->export($items,$filters,'excel');ob_start();$r->sendContent();$xml=ob_get_clean();file_put_contents('/tmp/registration-export-fixture.xls',$xml);
$check(substr($xml,0,8)===hex2bin('D0CF11E0A1B11AE1'),'Real OLE XLS, not XML');
$check(strpos($r->headers->get('Content-Disposition'),'.xls"')!==false,'XLS filename');
$check($r->headers->get('Cache-Control')==='no-store, private' || strpos($r->headers->get('Cache-Control'),'no-store')!==false,'Private cache');
foreach(['failure','changed','duplicate','short','limit'] as $mode){$threw=false;try{$s->collectAll(function($q)use($fixture,$mode){$r=$fixture($q);if($mode==='limit')$r['response']['total']=2501;if($q['page']===2){if($mode==='failure')$r['metaData']['code']=503;if($mode==='changed')$r['response']['total']=52;if($mode==='duplicate')$r['response']['registrasi'][0]['norec']='dummy-1';if($mode==='short')$r['response']['registrasi']=[];}return $r;},$filters);}catch(RuntimeException $e){$threw=true;}$check($threw,'Reject '.$mode);}
$empty=$s->collectAll(function($q){return ['metaData'=>['code'=>200],'response'=>['total'=>0,'page'=>1,'per_page'=>50,'registrasi'=>[]]];},$filters);$check($empty===[],'Valid empty export');
echo "$n export assertions passed; HTTP/SQL not live\n";
