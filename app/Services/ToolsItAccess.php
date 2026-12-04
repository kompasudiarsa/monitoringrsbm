<?php
namespace App\Services;
// Jhon | 2026-12-04 11:04 WITA | TAMBAH: hak Tools IT hanya dari daftar ruangan respons login terverifikasi, bukan ID akun atau input browser.
class ToolsItAccess
{
    public static function roomIds($mappings): array
    {
        if (!is_array($mappings)) return [];
        $ids = [];
        foreach ($mappings as $mapping) {
            if (!is_array($mapping)) continue;
            $id = $mapping['id'] ?? null;
            if (is_int($id) && $id > 0) $ids[] = $id;
            elseif (is_string($id) && preg_match('/^[1-9][0-9]*$/D', $id) && strlen($id) < 10) $ids[] = (int) $id;
        }
        return array_values(array_unique($ids));
    }
    public static function allows($identity): bool
    {
        return is_array($identity) && !empty($identity['id'])
            && ($identity['expires_at'] ?? 0) > time()
            && time() - ($identity['last_activity'] ?? 0) < 1800
            && in_array(355, $identity['room_ids'] ?? [], true);
    }
}
