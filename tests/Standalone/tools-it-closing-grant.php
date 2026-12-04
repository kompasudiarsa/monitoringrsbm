<?php
// Jhon | 2026-12-04 11:33 WITA | TAMBAH: grant terenkripsi, terikat sesi+aktor dan anti manipulasi ID.
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=new Illuminate\Container\Container;Illuminate\Container\Container::setInstance($app);Illuminate\Support\Facades\Facade::setFacadeApplication($app);
Illuminate\Support\Facades\Crypt::swap(new Illuminate\Encryption\Encrypter(str_repeat('x',32),'AES-256-CBC'));
$row=['norec'=>'dummy-id','tglregistrasi'=>'2026-12-04 09:00:00','tglpulang'=>null];
$token=App\Services\ToolsItClosingGrant::issue($row,'session-a','actor-a');$n=0;
if(App\Services\ToolsItClosingGrant::read($token,'session-a','actor-a')['norec']!=='dummy-id')throw new Exception('Grant');$n++;
foreach([[$token,'session-b','actor-a'],[$token,'session-a','actor-b'],['bad-token','session-a','actor-a']] as $case){try{App\Services\ToolsItClosingGrant::read(...$case);throw new LogicException('Accepted invalid');}catch(LogicException $e){throw $e;}catch(Throwable $e){$n++;}}
$decoded=json_decode(Illuminate\Support\Facades\Crypt::decryptString($token),true);$decoded['expires']=time()-1;$expired=Illuminate\Support\Facades\Crypt::encryptString(json_encode($decoded));try{App\Services\ToolsItClosingGrant::read($expired,'session-a','actor-a');throw new LogicException('Expired accepted');}catch(LogicException $e){throw $e;}catch(Throwable $e){$n++;}
echo "PASS $n encrypted edit-grant checks\n";
