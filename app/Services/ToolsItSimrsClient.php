<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
// Jhon | 2026-12-04 11:23 WITA | TAMBAH: lookup Tools IT server-to-server bertanda tangan; tidak menyimpan RM atau respons dalam log.
class ToolsItSimrsClient
{
    // Jhon | 2026-12-04 11:33 WITA | UBAH: transport signature bersama lookup dan update; tidak retry operasi tulis.
    private function send(string $resource, array $payload): array
    {
        $base = rtrim((string)config('services.api_simrs.base_url'), '/');
        $parts = parse_url($base);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http','https'],true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) throw new \RuntimeException('API tidak tersedia.');
        $base = preg_replace('~/(?:api/service|api|service)$~i','',$base);
        $token = (string)config('services.api_simrs.token'); $secret = (string)config('services.api_simrs.secret');
        if ($token === '' || $secret === '') throw new \RuntimeException('API tidak tersedia.');
        $url = $base.'/api/service/tools-it/error-pasien-closing'.$resource;
        $body = json_encode(array_merge($payload, ['_request_id'=>bin2hex(random_bytes(12))]), JSON_UNESCAPED_SLASHES);
        $time = (string)time();
        $signature = hash_hmac('sha256',implode("\n",['POST',parse_url($url,PHP_URL_PATH),$time,hash('sha256',$body)]),$secret);
        $response = Http::withOptions(['connect_timeout'=>5,'allow_redirects'=>false])->timeout(30)
            ->withHeaders(['Accept'=>'application/json','X-Token'=>$token,'X-Timestamp'=>$time,'X-Signature'=>$signature])
            ->withBody($body,'application/json')->post($url);
        $json = $response->json();
        $result = is_array($json) ? ($json['response'] ?? null) : null;
        if (!$response->successful() || (string)data_get($json,'metaData.code') !== '200' || !is_array($result)) {
            $code = $response->status();
            throw new \RuntimeException($code === 409 ? 'Data registrasi sudah berubah. Cari ulang sebelum menyimpan.' : ($code === 422 ? 'Tanggal tidak valid: harus berurutan sejak registrasi dan tidak melewati waktu sekarang (WITA).' : 'API belum dapat memproses permintaan. Periksa koneksi dan kesiapan tabel audit.'), $code);
        }
        return $result;
    }
    public function closing(string $nocm, int $page = 1): array
    {
        $result = $this->send('', compact('nocm','page'));
        if (!is_array($result['data'] ?? null) || !is_int($result['total'] ?? null) || $result['total'] < 0
            || ($result['page'] ?? null) !== $page || ($result['per_page'] ?? null) !== 50) throw new \RuntimeException('Respons API tidak valid.');
        return $result;
    }
    public function updateClosing(array $payload): array
    {
        $result = $this->send('/update', $payload);
        if (($result['updated'] ?? null) !== true) throw new \RuntimeException('Penyimpanan belum terkonfirmasi. Cari ulang untuk memeriksa status.');
        return $result;
    }
}
