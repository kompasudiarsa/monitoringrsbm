<?php
// Jhon | 2026-12-04 11:23 WITA | TAMBAH: HTTP fake memeriksa RM nol depan, body signature, prefix URL, dan kegagalan respons.
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=new Illuminate\Container\Container;Illuminate\Container\Container::setInstance($app);Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$app->instance('config',new Illuminate\Config\Repository(['services'=>['api_simrs'=>['base_url'=>'https://fixture.invalid/prefix/api/service','token'=>'dummy-token','secret'=>'dummy-secret']]]));
$http=new Illuminate\Http\Client\Factory;Illuminate\Support\Facades\Http::swap($http);$n=0;
$http->fake(function($request) use (&$n){
 if($request->method()!=='POST' || strpos($request->url(),'nocm')!==false)throw new Exception('method/URL');
 $body=$request->body();$data=json_decode($body,true);if($data['nocm']!=='0000123')throw new Exception('leading zero');
 $time=$request->header('X-Timestamp')[0];$signature=hash_hmac('sha256',implode("\n",['POST','/prefix/api/service/tools-it/error-pasien-closing',$time,hash('sha256',$body)]),'dummy-secret');
 if($request->header('X-Signature')[0]!==$signature)throw new Exception('signature');$n+=3;
 return Illuminate\Support\Facades\Http::response(['metaData'=>['code'=>200],'response'=>['data'=>[],'total'=>0,'page'=>1,'per_page'=>50,'tanggal_acuan'=>'2026-12-04']],200);
});
$result=(new App\Services\ToolsItSimrsClient)->closing('0000123');if($result['total']!==0)throw new Exception('empty');$n++;
Illuminate\Support\Facades\Http::swap((new Illuminate\Http\Client\Factory)->fake(['*'=>Illuminate\Support\Facades\Http::response(['unexpected'=>[]],200)]));
try{(new App\Services\ToolsItSimrsClient)->closing('0000123');throw new Exception('Accepted malformed response');}catch(RuntimeException $e){$n++;}
$compiler=new Illuminate\View\Compilers\BladeCompiler(new Illuminate\Filesystem\Filesystem,sys_get_temp_dir());file_put_contents('/tmp/tools-it-closing-compiled.php',$compiler->compileString(file_get_contents(dirname(__DIR__,2).'/resources/views/tools-it/closing.blade.php')));
echo "PASS $n closing HTTP contract checks; Blade compiled\n";
