<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use App\Services\BpjsVclaimService;
// Jhon | 2026-11-28 16:05 WITA | TAMBAH: transaksi hanya insert BPJS; tidak membuat reservasi/antrean SIMRS.
class SuratKontrolCreateController extends Controller
{
    // Jhon | 2026-11-28 16:44 WITA | TAMBAH: opsi terikat pasien dan sesi; dokter diturunkan dari jadwal poli, bukan semua dokter.
    // Jhon | 2026-11-30 11:39 WITA | UBAH: poli/dokter/jadwal surat kontrol dibaca dari API-SIMRS, transaksi BPJS tetap.
    public function options(Request $request, BpjsVclaimService $bpjs, \App\Services\SuratKontrolSimrsClient $simrs)
    {
        $input=$request->validate(['token'=>'required|string|max:4096','poli'=>'nullable|integer|min:1']);
        try { $grant=json_decode(Crypt::decryptString($input['token']),true); } catch (\Throwable $e) { $grant=null; }
        if (!is_array($grant) || ($grant['expires'] ?? 0)<time() || !hash_equals((string) ($grant['session'] ?? ''),hash('sha256',$request->session()->getId()))) return response()->json(['message'=>'Sesi pilihan kedaluwarsa. Muat ulang daftar.'],422);
        // Jhon | 2026-11-28 17:49 WITA | UBAH: tanggal bersumber dari grant reservasi, bukan tanggal bebas browser.
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($grant['reservationDate'] ?? ''))) return response()->json(['message'=>'Tanggal reservasi belum tersedia. Muat ulang halaman.'],422);
        $key='surkon_options.'.hash('sha256',$input['token']);
        try {
            if (empty($input['poli'])) {
                $history=$bpjs->kontrolSepHistory((string) ($grant['card'] ?? ''));
                if ((string) data_get($history,'metaData.code',data_get($history,'metadata.code'))!=='200') return response()->json(['message'=>'Histori SEP BPJS belum dapat diambil.'],502);
                $seps=[];
                foreach (data_get($history,'response.histori',[]) as $item) {
                    $sep=(string) data_get($item,'noSep');
                    if (preg_match('/^[A-Za-z0-9]{19}$/',$sep)) $seps[$sep]=['value'=>$sep,'label'=>$sep.' | '.data_get($item,'tglSep').' | '.data_get($item,'poli')];
                }
                // Jhon | 2026-11-28 17:28 WITA | UBAH: ambil seluruh poli aktif terpetakan, bukan 25 hasil awal.
                $polis=$simrs->poliBpjsOptions('', true);
                $polis=array_values(array_filter($polis,function($p){return !empty($p['id']) && !empty($p['kodepoli']);}));
                $request->session()->put($key,['seps'=>array_keys($seps),'polis'=>$polis,'schedules'=>[]]);
                return response()->json(['seps'=>array_values($seps),'polis'=>$polis])->header('Cache-Control','private, no-store');
            }
            $state=$request->session()->get($key,[]);
            if (!collect($state['polis'] ?? [])->contains(function($p) use($input){return (int)$p['id']===(int)$input['poli'];})) return response()->json(['message'=>'Pilih poli dari daftar SIMRS.'],422);
            $raw=$simrs->kontrolSchedules((int)$input['poli'], $grant['reservationDate']);
            $rows=data_get($raw,'response.data',data_get($raw,'data',[]));
            if (!is_array($rows)) throw new \RuntimeException();
            $doctors=$simrs->listDokterPaging('',1000);
            $master=collect(data_get($doctors,'response.dokter',data_get($doctors,'dokter',[])))->keyBy('id');
            $choices=[];
            foreach ($rows as $row) {
                $doctor=$master->get(data_get($row,'objectpegawaifk'));
                $code=data_get($doctor,'kddokterbpjs');
                if (!$code || (int)data_get($row,'quota',0)<=0) continue;
                if (stripos((string)data_get($row,'statuspraktek'),'libur')!==false || stripos((string)data_get($row,'statuspraktek'),'cuti')!==false) continue;
                try { $date=\Carbon\Carbon::createFromFormat('d-m-Y',(string)data_get($row,'tanggal'))->format('Y-m-d'); } catch (\Throwable $e) { continue; }
                // Jhon | 2026-11-28 17:16 WITA | TAMBAH: bawa ID dokter SIMRS sampai opsi UI.
                if ($date !== $grant['reservationDate']) continue;
                $choices[]=['doctorId'=>(string)data_get($row,'objectpegawaifk'),'id'=>(string)data_get($row,'id'),'doctor'=>(string)$code,'name'=>(string)data_get($doctor,'namalengkap'),'date'=>$date,'start'=>data_get($row,'jammulai'),'end'=>data_get($row,'jamakhir'),'quota'=>data_get($row,'quota'),'poli'=>(int)$input['poli']];
            }
            $state['schedules']=$choices; $request->session()->put($key,$state);
            return response()->json(['schedules'=>$choices])->header('Cache-Control','private, no-store');
        } catch (\Throwable $e) { return response()->json(['message'=>'Pilihan SIMRS belum dapat dimuat. Coba buka kembali form.'],502); }
    }

    public function store(Request $request, BpjsVclaimService $service)
    {
        $input=$request->validate(['token'=>'required|string|max:4096','poliSimrs'=>'required|integer|min:1','poliKontrol'=>'required|string|max:20|regex:/^[A-Za-z0-9]+$/','kodeDokter'=>'required|string|max:20|regex:/^[0-9]+$/','tglRencanaKontrol'=>'required|date_format:Y-m-d|after_or_equal:today','confirm'=>'required|accepted','noSEP'=>'required|string|size:19','schedule'=>'required|string|max:50']);
        try { $grant=json_decode(Crypt::decryptString($input['token']),true); } catch (\Throwable $e) { $grant=null; }
        if (!is_array($grant) || ($grant['expires'] ?? 0)<time() || !hash_equals((string) ($grant['session'] ?? ''),hash('sha256',$request->session()->getId())) || !preg_match('/^[A-Za-z0-9]{19}$/',(string) ($grant['sep'] ?? ''))) return response()->json(['message'=>'Identitas baris tidak valid/kedaluwarsa. Muat ulang daftar.'],422);
        // Jhon | 2026-11-28 17:49 WITA | TAMBAH: tolak pengiriman dengan tanggal berbeda dari reservasi.
        if (($grant['reservationDate'] ?? '') !== $input['tglRencanaKontrol']) return response()->json(['message'=>'Tanggal kontrol harus sama dengan tanggal reservasi. Muat ulang pilihan.'],422);
        // Jhon | 2026-11-28 16:44 WITA | TAMBAH: validasi pilihan dari opsi server, bukan kode bebas dari browser.
        // Jhon | 2026-11-28 19:00 WITA | UBAH: validasi ID poli SIMRS selain mapping BPJS.
        $state=$request->session()->get('surkon_options.'.hash('sha256',$input['token']),[]);
        $choice=collect($state['schedules'] ?? [])->first(function($s)use($input){return $s['id']===$input['schedule'] && $s['doctor']===$input['kodeDokter'] && $s['date']===$input['tglRencanaKontrol'];});
        $poli=$choice ? collect($state['polis'] ?? [])->first(function($p)use($choice){return (int)$p['id']===$choice['poli'];}) : null;
        if (!in_array($input['noSEP'],$state['seps'] ?? [],true) || !$choice || !$poli || (int)$poli['id']!==(int)$input['poliSimrs'] || (string)$poli['kodepoli']!==$input['poliKontrol']) return response()->json(['message'=>'Pilihan SEP/poli/dokter/jadwal tidak sesuai. Muat ulang pilihan.'],422);
        $grant['sep']=$input['noSEP'];
        $user=(string) $request->session()->get('monitoring_auth.name','');
        if ($user==='') return response()->json(['message'=>'Sesi penginput tidak tersedia. Login kembali.'],401);
        // Kunci SEP/tanggal melintasi sesi; hasil tidak pasti tidak boleh otomatis diulang.
        $key='surkon-create:'.hash('sha256',$grant['sep'].'|'.$input['tglRencanaKontrol']);
        if (!Cache::add($key,'pending',86400)) return response()->json(['message'=>'Permintaan SEP/tanggal ini sudah dikirim. Periksa surat di BPJS sebelum mengulang; bila belum jelas hubungi pengelola.'],409);
        $result=$service->createSuratKontrol(['noSEP'=>$grant['sep'],'kodeDokter'=>$input['kodeDokter'],'poliKontrol'=>$input['poliKontrol'],'tglRencanaKontrol'=>$input['tglRencanaKontrol'],'user'=>$user]);
        $code=(string) data_get($result,'metaData.code',data_get($result,'metadata.code',''));
        $number=data_get($result,'response.noSuratKontrol');
        if ($code==='200' && is_string($number) && $number!=='') {
            Cache::put($key,'done',86400);
            return response()->json(['message'=>'Surat kontrol berhasil dibuat di BPJS. Tidak membuat reservasi atau memperbarui nomor surat SIMRS.','number'=>$number])->header('Cache-Control','private, no-store');
        }
        // Jhon | 2026-11-28 18:36 WITA | UBAH: tampilkan metadata BPJS meski hasil transaksi belum pasti; jangan sembunyikan pesan upstream.
        $bpjsMessage=data_get($result,'metaData.message',data_get($result,'metadata.message'));
        $bpjsMessage=is_scalar($bpjsMessage) ? mb_substr(strip_tags((string)$bpjsMessage),0,700) : '';
        $bpjsDetail=($code!=='' ? 'Kode BPJS: '.$code.'. ' : '').($bpjsMessage!=='' ? 'Pesan BPJS: '.$bpjsMessage.' ' : '');
        if (!empty($result['uncertain']) || $code==='' || (is_numeric($code) && (int) $code>=500) || $code==='200' || isset($result['decrypt_error'])) {
            $reason=$result['reason'] ?? '';
            if ($reason==='connection') $detail='Koneksi ke BPJS terputus atau melewati batas waktu; respons BPJS tidak diterima.';
            elseif ($reason==='invalid_json') $detail='Respons layanan bukan JSON yang dapat dibaca (HTTP '.(int)($result['http_status'] ?? 0).').';
            elseif ($reason==='processing') $detail='Aplikasi mengalami kesalahan saat memproses pengiriman; pesan BPJS belum tersedia.';
            elseif (isset($result['decrypt_error'])) $detail='Isi respons BPJS gagal didekripsi/dibaca.';
            elseif ($code==='200') $detail='BPJS mengembalikan kode 200 tetapi nomor surat belum dapat dibaca.';
            else $detail='Hasil transaksi belum dapat dipastikan dari respons layanan.';
            return response()->json(['message'=>$bpjsDetail.$detail.' Jangan kirim ulang; periksa surat di BPJS/VClaim terlebih dahulu.','state'=>'uncertain','bpjs_code'=>$code ?: null],502)->header('Cache-Control','private, no-store');
        }
        Cache::forget($key);
        return response()->json(['message'=>'BPJS menolak. '.$bpjsDetail],422)->header('Cache-Control','private, no-store');
    }
}
