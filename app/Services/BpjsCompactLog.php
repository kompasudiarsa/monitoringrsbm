<?php
namespace App\Services;
// Jhon | 2026-12-04 11:46 WITA | TAMBAH: log berukuran tetap, tanpa salinan raw+decoded dan tanpa nilai payload/identitas pada endpoint.
class BpjsCompactLog
{
    public static function record(string $method, string $endpoint, array $payload, ?int $status, string $raw, array $decoded, float $startedAt, bool $vclaim = false): array
    {
        $metadata = $decoded['metaData'] ?? $decoded['metadata'] ?? [];
        $code = is_array($metadata) ? ($metadata['code'] ?? null) : null;
        $code = is_scalar($code) && preg_match('/^[A-Za-z0-9_.-]{1,32}$/D', (string)$code) ? (string)$code : null;
        // Sukses bisnis tidak disimpulkan dari HTTP200 saja; kode lain tetap tercatat sebagai gagal/unknown.
        $success = $status !== null && $status >= 200 && $status < 300 && in_array($code,['200','201'],true);
        $response = $decoded['response'] ?? null;
        $list = is_array($response) && is_array($response['list'] ?? null) ? $response['list'] : $response;
        $summary = [
            '_log_mode'=>'compact-v1', 'outcome'=>$success ? 'success' : 'failed_or_unknown',
            'raw_bytes'=>strlen($raw), 'response_type'=>gettype($response),
            'response_items'=>is_array($list) ? count($list) : null,
        ];
        // Hash membantu mencocokkan respons gagal berulang tanpa menyimpan respons sensitif atau HTML error.
        if (!$success) $summary['response_sha256'] = hash('sha256',$raw);
        return [
            'method'=>substr(strtoupper($method),0,10),
            'endpoint'=>($vclaim ? '[VCLAIM] ' : '').self::endpoint($endpoint),
            'request_payload'=>json_encode(['_log_mode'=>'compact-v1','field_count'=>count($payload)]),
            'status_code'=>$status, 'metadata_code'=>$code,
            'metadata_message'=>$success ? 'Berhasil (log ringkas)' : 'Gagal atau status belum pasti; lihat kode HTTP/BPJS (log ringkas)',
            'raw_response'=>null, 'decoded_response'=>json_encode($summary, JSON_UNESCAPED_SLASHES),
            'duration_ms'=>max(0,(int)((microtime(true)-$startedAt)*1000)),
            'created_at'=>now(), 'updated_at'=>now(),
        ];
    }
    private static function endpoint(string $endpoint): string
    {
        // Segmen statis dipertahankan; nomor kartu/SEP/booking/nama dan query tidak pernah disalin ke log.
        $known = ['antrean','pendaftaran','tanggal','kodebooking','aktif','kodepoli','kodedokter','hari','jampraktek','dashboard','waktutunggu','waktu','rs','server','getlisttask','batal','RencanaKontrol','ListRencanaKontrol','tglAwal','tglAkhir','filter','Rujukan','RS','monitoring','HistoriPelayanan','NoKartu','tglMulai','tglAkhir','SEP','insert','update','delete','Dokter','Poli','JadwalPraktekDokter','kodeDokter','kodePoli','tglRencanaKontrol'];
        $path = explode('?', $endpoint,2)[0];
        $segments = explode('/',trim($path,'/'));
        $safe = [];
        foreach (array_slice($segments,0,25) as $segment) $safe[] = in_array($segment,$known,true) ? $segment : '{value}';
        return substr('/'.implode('/',$safe),0,240);
    }
}
