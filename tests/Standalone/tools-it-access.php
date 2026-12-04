<?php
// Jhon | 2026-12-04 11:04 WITA | TAMBAH: fixture otorisasi Tools IT; tanpa koneksi SIMRS atau data pasien.
require __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/../../app/Services/ToolsItAccess.php';
use App\Services\ToolsItAccess;
$count = 0;
function checkIt($condition) { global $count; if (!$condition) throw new RuntimeException('Failed assertion '.($count+1)); $count++; }
$identity = ['id'=>'user-test','expires_at'=>time()+3600,'last_activity'=>time(),'room_ids'=>[355]];
checkIt(ToolsItAccess::allows($identity));
checkIt(!ToolsItAccess::allows(array_replace($identity, ['room_ids'=>[354]])));
checkIt(!ToolsItAccess::allows(array_replace($identity, ['room_ids'=>[],'id'=>355])));
checkIt(!ToolsItAccess::allows(array_replace($identity, ['expires_at'=>time()-1])));
checkIt(!ToolsItAccess::allows(array_replace($identity, ['last_activity'=>time()-1801])));
checkIt(!ToolsItAccess::allows(null));
checkIt(!ToolsItAccess::allows(array_replace($identity, ['room_ids'=>['355']])));
checkIt(ToolsItAccess::roomIds([['id'=>'355'],['id'=>355],['id'=>322]]) === [355,322]);
checkIt(ToolsItAccess::roomIds([['id'=>'355wrong'],['id'=>true],['id'=>355.0],['objectruanganfk'=>355]]) === []);
checkIt(ToolsItAccess::roomIds(null) === []);
// Exercise middleware itself with a real Request/session; abort helper delegates to this isolated app.
$app = new class extends Illuminate\Container\Container { public function abort($code, $message='', array $headers=[]) { throw new Symfony\Component\HttpKernel\Exception\HttpException($code,$message); } };
Illuminate\Container\Container::setInstance($app);
$request = Illuminate\Http\Request::create('/tools-it');
$session = new Illuminate\Session\Store('tools-it-test',new Illuminate\Session\ArraySessionHandler(120));
$request->setLaravelSession($session);
$middleware = new App\Http\Middleware\ToolsItRoom;
foreach ([$identity, array_replace($identity,['room_ids'=>[]]), null] as $i=>$who) {
    $session->put('monitoring_auth',$who);
    try { $result=$middleware->handle($request,function(){return 'allowed';}); checkIt($i===0 && $result==='allowed'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { checkIt($i!==0 && $e->getStatusCode()===403); }
}
$compiler = new Illuminate\View\Compilers\BladeCompiler(new Illuminate\Filesystem\Filesystem,sys_get_temp_dir());
foreach (['menu','tools-it/index'] as $view) { $compiled=$compiler->compileString(file_get_contents(__DIR__.'/../../resources/views/'.$view.'.blade.php')); checkIt(strpos($compiled,'<?php')!==false); }
echo 'PASS '.$count." Tools IT policy/middleware/compile checks\n";
