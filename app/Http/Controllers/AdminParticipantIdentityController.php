<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PengajuanMagang;
use App\Services\SimpklActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminParticipantIdentityController extends Controller
{
    public static function version(User $user, PengajuanMagang $p): string
    {
        return hash('sha256', json_encode([$user->name, $p->nama, $p->instansi_pendidikan, $p->jurusan], JSON_THROW_ON_ERROR));
    }

    public function update(Request $request, User $peserta)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        abort_unless($peserta->role === 'peserta' && $peserta->pengajuan_id, 404);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:180', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'instansi_pendidikan' => ['required', 'string', 'max:180', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'jurusan' => ['required', 'string', 'max:180', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'identity_version' => ['required', 'string', 'size:64'],
            'identity_verified' => ['accepted'],
        ], ['identity_verified.accepted' => 'Pastikan identitas telah diperiksa dengan peserta.']);
        $fields = [];
        foreach (['nama', 'instansi_pendidikan', 'jurusan'] as $key) {
            $fields[$key] = trim($data[$key]);
            if ($fields[$key] === '') throw ValidationException::withMessages([$key => 'Kolom ini wajib diisi.']);
        }
        $changed = DB::transaction(function () use ($peserta, $data, $fields) {
            $p = PengajuanMagang::whereKey($peserta->pengajuan_id)->lockForUpdate()->firstOrFail();
            $u = User::whereKey($peserta->id)->lockForUpdate()->firstOrFail();
            abort_unless($u->role === 'peserta' && (int) $u->pengajuan_id === (int) $p->id, 404);
            if (!hash_equals(self::version($u, $p), $data['identity_version'])) {
                throw ValidationException::withMessages(['identity_version' => 'Identitas telah berubah. Batal dan buka kembali formulir sebelum menyimpan.']);
            }
            $before = [];
            foreach ($fields as $key => $value) if ($p->{$key} !== $value) $before[$key] = $p->{$key};
            if ($u->name !== $fields['nama']) $before['nama akun'] = $u->name;
            if (!$before) return [];
            if (isset($before['nama']) || isset($before['instansi_pendidikan'])) {
                $legacyIssued = DB::table('sertifikat_pengajuan as s')->where('s.pengajuan_id', $p->id)
                    ->where('s.status', 'diterbitkan')->whereNotExists(function ($query) {
                        $query->selectRaw('1')->from('sertifikat_verifikasi as v')->whereColumn('v.sertifikat_id', 's.id');
                    })->exists();
                if ($legacyIssued) throw ValidationException::withMessages(['nama' => 'Sertifikat terbit lama belum memiliki rekaman verifikasi. Periksa sertifikat sebelum mengubah nama atau instansi.']);
            }
            $p->update($fields);
            $u->forceFill(['name' => $fields['nama']])->save();
            return array_keys($before);
        });
        if ($changed) SimpklActivity::record('administrasi', 'Identitas peserta diperbarui', $request->user(), 'Peserta #'.$peserta->id.' | '.implode(', ', $changed));
        return redirect()->route('admin.peserta.detail', ['peserta'=>$peserta, 'tab'=>'identitas'])->with('success', $changed ? 'Identitas peserta berhasil diperbarui.' : 'Identitas peserta tidak berubah.');
    }
}
