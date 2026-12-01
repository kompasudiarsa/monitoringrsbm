<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
// Jhon | 2026-11-30 11:39 WITA | TAMBAH: pemanggil khusus surat kontrol ke API-SIMRS bertanda tangan; fitur lain tetap backend lama.
class SuratKontrolSimrsClient extends SimrsApiService
{
    private function read(string $resource,array $query): array
    {
        $base=rtrim((string)config('services.api_simrs.base_url'),'/');
        $parts=parse_url($base);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '',['http','https'],true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) throw new \RuntimeException('Alamat API-SIMRS belum valid.');
        $token=(string)config('services.api_simrs.token');$secret=(string)config('services.api_simrs.secret');
        if ($token==='' || $secret==='') throw new \RuntimeException('Konfigurasi signature API-SIMRS belum lengkap.');
        $base=preg_replace('~/(?:api/service|api|service)$~i','',$base);
        $query['_request_id']=bin2hex(random_bytes(12));ksort($query);
        $uri='/api/service/monitoring/surat-kontrol/'.$resource.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
        $url=$base.$uri;
        // Prefix aplikasi dalam base URL ikut canonical signature, persis request yang dikirim.
        $canonical=parse_url($url,PHP_URL_PATH).'?'.parse_url($url,PHP_URL_QUERY);$time=(string)time();
        $signature=hash_hmac('sha256',implode("\n",['GET',$canonical,$time,hash('sha256','')]),$secret);
        try {$response=Http::withOptions(['connect_timeout'=>5,'allow_redirects'=>false])->timeout(60)->withHeaders(['Accept'=>'application/json','X-Token'=>$token,'X-Timestamp'=>$time,'X-Signature'=>$signature])->get($url);}
        // Jhon | 2026-11-30 13:38 WITA | UBAH: bedakan error koneksi dan transport kode; tujuan tanpa query/header/rahasia.
        catch (\Illuminate\Http\Client\ConnectionException $e) {
            $reason='koneksi gagal';$detail=$e->getMessage();
            if (preg_match('/cURL error 6\b|could not resolve host/i',$detail)) $reason='nama host tidak dapat di-resolve';
            elseif (preg_match('/cURL error 7\b|connection refused|failed to connect/i',$detail)) $reason='tidak dapat terhubung ke host/port API';
            elseif (preg_match('/cURL error 28\b|timed out|timeout/i',$detail)) $reason='batas waktu koneksi/respons API terlewati';
            elseif (preg_match('/cURL error (35|60)\b|SSL certificate/i',$detail)) $reason='verifikasi/koneksi TLS gagal';
            throw new \RuntimeException('API-SIMRS: '.$reason.'. Tujuan: '.strtok($url,'?').'.');
        }
        catch (\Throwable $e) {throw new \RuntimeException('Pemanggil API-SIMRS mengalami error transport aplikasi ('.class_basename($e).'); bukan bukti timeout.');}
        $json=$response->json();
        if (!$response->successful() || !is_array($json) || (string)data_get($json,'metaData.code')!=='200' || !is_array($json['response'] ?? null)) throw new \RuntimeException('API-SIMRS surat kontrol belum dapat dibaca (HTTP '.$response->status().'). Tujuan: '.strtok($url,'?').'.');
        // Jhon | 2026-11-30 11:47 WITA | TAMBAH: kontrak list wajib ada; respons 200 cacat bukan daftar kosong yang sah.
        $keys=['registrasi-gap'=>'registrasi','riwayat'=>'riwayat','poli'=>'ruangan_RJ','dokter'=>'dokter','jadwal'=>'data'];
        if (!isset($keys[$resource]) || !is_array($json['response'][$keys[$resource]] ?? null)) throw new \RuntimeException('Struktur respons API-SIMRS surat kontrol tidak sesuai.');
        return $json;
    }
    public function getRiwayatKontrol(string $dari,string $sampai,string $kategori='tglreservasi',string $isAllPeriode='undefined'): array
    {
        try {return $this->read('riwayat',compact('dari','sampai','kategori','isAllPeriode'));}
        catch (\Throwable $e) {return ['metaData'=>['code'=>503,'message'=>$e->getMessage()],'response'=>['riwayat'=>[]]];}
    }
    // Jhon | 2026-11-30 23:30 WITA | TAMBAH: request mode registrasi terpisah, tidak dipanggil oleh mode surat lama.
    public function registrationGaps(array $query): array {return $this->read('registrasi-gap',$query);}
    public function listRuanganRawatJalan(string $query='',bool $semua=false): array {return $this->read('poli',['query'=>$query,'semua'=>$semua?1:0]);}
    public function listDokterPaging(string $name='',int $limit=1000): array {return $this->read('dokter',['name'=>$name,'limit'=>$limit]);}
    public function kontrolSchedules(int $poli,?string $tanggal=null): array
    {
        $tanggal=$tanggal ?? now()->format('Y-m-d');
        return $this->read('jadwal',['objectruanganfk'=>$poli,'tglAwal'=>$tanggal,'tglAkhir'=>$tanggal]);
    }
}
