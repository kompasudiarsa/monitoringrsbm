<?php
// Jhon | 2026-11-30 13:40 WITA | TAMBAH: regresi kartu null hasil cleanNoKartu, tanpa data pasien/jaringan.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../../app/Services/SuratKontrolMatcher.php';
$m=new \App\Services\SuratKontrolMatcher;$count=0;
$cases=[
 [true,true,null,'2026-11-30',null,false],
 [true,true,'','2026-11-30',null,false],
 [true,true,'   ','2026-11-30',null,false],
 [true,true,'000123','2026-11-30',null,true],
 [true,false,'000123','2026-11-30',null,false],
 [true,true,'000123',null,null,false],
 [true,true,'000123','2026-11-30','DUMMY-SURAT',false],
 [false,true,'000123','2026-11-30',null,false],
];
foreach($cases as $case){$expected=array_pop($case);if($m->simrsCreatedWithoutBpjs(...$case)!==$expected)throw new \RuntimeException('Nullable card regression');$count++;}
echo $count." nullable-card checks passed; dummy only\n";
