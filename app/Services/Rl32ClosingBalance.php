<?php
// Jhon | 2026-11-29 12:19 WITA | UBAH: rollback RL3.2 ke cadangan sebelum juknis atas permintaan Pasek; bukan pengesahan data laporan.
namespace App\Services;
// Jhon | 2026-11-29 08:43 WITA | TAMBAH: saldo dari komponen rekap, tanpa mengganti query sensus atau memaksa angka acuan.
class Rl32ClosingBalance
{
    public function apply(array $data): array
    {
        $plus=['pasienawalbulan','pasienmasuk','pasienpindahan'];
        $minus=['pasiendipindahkan','pasienkeluarhidup','matikurang48jaml','matilebih48jaml','matikurang48jamp','matilebih48jamp'];
        $changed=0; $incomplete=0;
        if (!isset($data['data']) || !is_array($data['data'])) return $data;
        foreach ($data['data'] as &$row) {
            if (!is_array($row)) continue;
            $complete=true;
            foreach (array_merge($plus,$minus) as $key) {
                if (!array_key_exists($key,$row) || !is_scalar($row[$key]) || !preg_match('/^[0-9]+$/',(string)$row[$key])) { $complete=false; break; }
            }
            $row['pasienakhirbulan_api']=$row['pasienakhirbulan'] ?? null;
            if (!$complete) { $row['pasienakhirbulan']=null; $incomplete++; continue; }
            $balance=0;
            foreach ($plus as $key) $balance+=(int)$row[$key];
            foreach ($minus as $key) $balance-=(int)$row[$key];
            if (!is_numeric($row['pasienakhirbulan_api']) || (int)$row['pasienakhirbulan_api']!==$balance) $changed++;
            $row['pasienakhirbulan']=$balance;
        }
        unset($row);
        $data['warnings']['saldo_akhir_dihitung_ulang']=$changed;
        $data['warnings']['saldo_akhir_komponen_kosong']=$incomplete;
        return $data;
    }
}
