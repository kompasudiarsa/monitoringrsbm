<?php
namespace App\Http\Controllers;
// Jhon | 2026-12-04 11:04 WITA | TAMBAH: halaman Tools IT; belum membuka operasi update tanpa definisi masalah dan field.
class ToolsItController extends Controller
{
    public function index()
    {
        return view('tools-it.index');
    }
    // Jhon | 2026-12-04 11:11 WITA | TAMBAH: halaman menu saja, tanpa query pasien atau operasi perubahan closing.
    public function closing()
    {
        return view('tools-it.closing');
    }
    // Jhon | 2026-12-04 11:23 WITA | TAMBAH: validasi RM sebagai string agar nol depan utuh, gagal API terpisah dari hasil kosong.
    public function searchClosing(\Illuminate\Http\Request $request, \App\Services\ToolsItSimrsClient $client)
    {
        // Jhon | 2026-12-04 11:29 WITA | UBAH: terima RM bertitik atau angka polos sebagai string persis, tanpa menghapus titik/nol depan.
        $input = $request->validate(['nocm'=>'required|string|max:30|regex:/^[0-9]+(?:\.[0-9]+)*$/', 'page'=>'nullable|integer|min:1|max:100000']);
        $result = null; $error = null;
        try {
            $result = $client->closing($input['nocm'], (int)($input['page'] ?? 1));
            // Jhon | 2026-12-04 11:33 WITA | TAMBAH: hanya baris yang dibaca server memperoleh izin edit; bukan ID bebas dari browser.
            foreach ($result['data'] as &$row) {
                if (!empty($row['norec']) && !empty($row['tglregistrasi'])) $row['edit_token'] = \App\Services\ToolsItClosingGrant::issue($row,$request->session()->getId(),(string)$request->session()->get('monitoring_auth.id'));
            }
            unset($row);
        }
        catch (\Throwable $e) { $error = 'Pengecekan belum berhasil. Pastikan API-SIMRS sudah diperbarui dan dapat dihubungi, lalu coba kembali.'; }
        return response()->view('tools-it.closing', ['nocm'=>$input['nocm'],'result'=>$result,'lookupError'=>$error])->header('Cache-Control','private, no-store');
    }
    // Jhon | 2026-12-04 11:33 WITA | TAMBAH: update eksplisit dari modal, grant sesi dan tanpa retry otomatis; alasan petugas wajib untuk audit.
    public function updateClosing(\Illuminate\Http\Request $request, \App\Services\ToolsItSimrsClient $client)
    {
        foreach (['tglpulang','tglclosing'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $value = str_replace('T',' ',$value);
                if (strlen($value)===16) $value .= ':00';
                $request->merge([$field=>$value]);
            }
        }
        // Jhon | 2026-12-04 11:59 WITA | UBAH: wajibkan alasan nonkosong dan teruskan ke audit API.
        $request->merge(['reason'=>is_string($request->input('reason')) ? trim($request->input('reason')) : $request->input('reason')]);
        $input = $request->validate(['reason'=>'required|string|max:1000','edit_token'=>'required|string|max:4096','tglpulang'=>'required|date_format:Y-m-d H:i:s','tglclosing'=>'required|date_format:Y-m-d H:i:s']);
        try { $grant = \App\Services\ToolsItClosingGrant::read($input['edit_token'],$request->session()->getId(),(string)$request->session()->get('monitoring_auth.id')); }
        catch (\Throwable $e) { return response()->json(['message'=>'Izin edit tidak valid atau kedaluwarsa. Cari ulang data.'],422); }
        // Jhon | 2026-12-04 12:16 WITA | PINDAH: jurnal monitoring ditulis sebelum panggilan API; gagal audit tidak mengirim update.
        $auditId = (string) \Illuminate\Support\Str::uuid();
        try {
            $auditDb = \Illuminate\Support\Facades\DB::connection();
            $auditDb->table('tools_it_closing_audits')->insert([
                'id'=>$auditId, 'registration_norec'=>$grant['norec'],
                'actor_id'=>(string)$request->session()->get('monitoring_auth.id'),
                'old_tglpulang'=>$grant['tglpulang'], 'old_tglclosing'=>null,
                'new_tglpulang'=>$input['tglpulang'], 'new_tglclosing'=>$input['tglclosing'],
                'reason'=>$input['reason'], 'status'=>'pending',
                'created_at'=>\Carbon\Carbon::now('Asia/Makassar'), 'updated_at'=>\Carbon\Carbon::now('Asia/Makassar'),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message'=>'Audit monitoring belum dapat disimpan. Tidak ada update yang dikirim ke SIMRS.'],503);
        }
        try {
            $result = $client->updateClosing(['norec'=>$grant['norec'],'expected_tglregistrasi'=>$grant['tglregistrasi'],'expected_tglpulang'=>$grant['tglpulang'],
                'tglpulang'=>$input['tglpulang'],'tglclosing'=>$input['tglclosing'],'reason'=>$input['reason'],'actor_id'=>(string)$request->session()->get('monitoring_auth.id')]);
        } catch (\Throwable $e) {
            // Jhon | 2026-12-04 12:16 WITA | TAMBAH: timeout bukan bukti update gagal; pending tetap bisa direkonsiliasi.
            try { $auditDb->table('tools_it_closing_audits')->where('id',$auditId)->update([
                'status'=>in_array($e->getCode(),[409,422],true) ? 'rejected' : 'unknown',
                'updated_at'=>\Carbon\Carbon::now('Asia/Makassar')]); } catch (\Throwable $auditError) {}
            $message = $e instanceof \RuntimeException ? $e->getMessage() : 'Permintaan belum berhasil. Cari ulang untuk memeriksa status sebelum mencoba lagi.';
            return response()->json(['message'=>$message],in_array($e->getCode(),[409,422],true) ? $e->getCode() : 503);
        }
        try {
            $auditDb->table('tools_it_closing_audits')->where('id',$auditId)->update(['status'=>'confirmed','updated_at'=>\Carbon\Carbon::now('Asia/Makassar')]);
        } catch (\Throwable $e) {
            return response()->json(['message'=>'Tanggal sudah diperbarui di SIMRS, tetapi konfirmasi audit monitoring belum tersimpan. Cari ulang; jangan kirim ulang update.'],503);
        }
        $request->session()->flash('tools_it_success','Tanggal pulang dan closing berhasil disimpan. Registrasi yang telah closing tidak muncul lagi pada daftar ini.');
        return response()->json(['message'=>'Tanggal berhasil disimpan.','updated'=>true]);
    }
}
