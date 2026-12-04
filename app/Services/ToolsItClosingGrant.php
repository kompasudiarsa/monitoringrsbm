<?php
namespace App\Services;
use Illuminate\Support\Facades\Crypt;
// Jhon | 2026-12-04 11:33 WITA | TAMBAH: grant edit dari hasil pencarian, terikat pengguna+sesi, snapshot tanggal dan masa berlaku15menit.
class ToolsItClosingGrant
{
    public static function issue(array $row, string $session, string $actor): string
    {
        return Crypt::encryptString(json_encode(['norec'=>$row['norec'],'tglregistrasi'=>$row['tglregistrasi'],'tglpulang'=>$row['tglpulang'] ?? null,'session'=>hash('sha256',$session),'actor'=>$actor,'expires'=>time()+900]));
    }
    public static function read(string $token, string $session, string $actor): array
    {
        $grant = json_decode(Crypt::decryptString($token),true);
        if (!is_array($grant) || ($grant['expires'] ?? 0) <= time() || !hash_equals((string)($grant['session'] ?? ''),hash('sha256',$session))
            || !hash_equals((string)($grant['actor'] ?? ''),$actor) || empty($grant['norec']) || empty($grant['tglregistrasi'])) throw new \RuntimeException('Invalid grant');
        return $grant;
    }
}
