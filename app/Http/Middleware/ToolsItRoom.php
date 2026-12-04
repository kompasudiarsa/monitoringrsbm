<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Services\ToolsItAccess;
// Jhon | 2026-12-04 11:04 WITA | TAMBAH: periksa izin di server untuk seluruh route Tools IT, termasuk akses URL langsung.
class ToolsItRoom
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(ToolsItAccess::allows($request->session()->get('monitoring_auth')), 403, 'Akses Tools IT memerlukan mapping ruangan 355. Silakan login ulang jika mapping baru diperbarui.');
        return $next($request);
    }
}
