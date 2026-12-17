<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ParticipantLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** SIMPKL v5.5: period completion and account activation are independent states. */
final class ParticipantArchiveController extends Controller
{
    private function ensureReady(User $user): void
    {
        abort_unless($user->role === 'peserta', 404);
        
        abort_unless(Schema::hasColumn('users', 'manual_deactivated_at'), 503,
            'Jalankan php artisan migrate agar fitur nonaktif manual tersedia.');
    }

    /** The admin deliberately disables a completed participant's login. */
    public function deactivate(Request $request, User $peserta)
    {
        $this->ensureReady($peserta);
        DB::transaction(function () use ($peserta, $request): void {
            $user = User::query()->whereKey($peserta->id)->lockForUpdate()->firstOrFail();
            $this->ensureReady($user);
            /* Even an account previously auto-disabled by v5.3.1 needs explicit admin confirmation. */
            $user->forceFill([
                'is_active' => false,
                'remember_token' => \Illuminate\Support\Str::random(60),
                'manual_deactivated_at' => $user->manual_deactivated_at ?: now(),
                'manual_deactivated_by' => $request->user()->id,
            ])->save();
        }, 3);
        Log::info('SIMPKL akun selesai dinonaktifkan manual', [
            'admin_id' => $request->user()->id, 'peserta_id' => $peserta->id,
        ]);
        return redirect()->route('admin.peserta', ['status' => ParticipantLifecycle::isFinished($peserta) ? 'selesai' : 'aktif'])
            ->with('success', 'Akun peserta berhasil dinonaktifkan. Data tetap tersimpan.');
    }

    /** Admin can correct a previous deactivation; never activate a never-activated account. */
    public function reactivate(Request $request, User $peserta)
    {
        $this->ensureReady($peserta);
        DB::transaction(function () use ($peserta): void {
            $user = User::query()->whereKey($peserta->id)->lockForUpdate()->firstOrFail();
            $this->ensureReady($user);
            if (!$user->activated_at) {
                throw ValidationException::withMessages([
                    'akun' => 'Akun peserta belum pernah diaktivasi. Gunakan prosedur aktivasi resmi.',
                ]);
            }
            $user->forceFill([
                'is_active' => true,
                'remember_token' => \Illuminate\Support\Str::random(60),
                'manual_deactivated_at' => null,
                'manual_deactivated_by' => null,
            ])->save();
        }, 3);
        Log::info('SIMPKL akun peserta selesai diaktifkan kembali', [
            'admin_id' => $request->user()->id, 'peserta_id' => $peserta->id,
        ]);
        return redirect()->route('admin.peserta', ['status' => ParticipantLifecycle::isFinished($peserta) ? 'selesai' : 'aktif'])
            ->with('success', 'Akun peserta kembali aktif. Periode kegiatan tetap Selesai.');
    }

    private function reject(string $message, ?string $detail = null): never
    {
        if ($detail !== null) {
            Log::warning('SIMPKL penghapusan peserta ditolak', ['reason' => $detail]);
        }
        throw ValidationException::withMessages(['konfirmasi_hapus' => $message]);
    }

    /** Explicit admin deletion, without requiring prior deactivation. */
    public function destroy(Request $request, User $peserta)
    {
        abort_unless($request->user()?->role === 'admin' && $request->user()->is_active, 403);
        $this->ensureReady($peserta);
        $wasFinished = ParticipantLifecycle::isFinished($peserta);
        try {
            return $this->destroyConfirmed($request, $peserta, $wasFinished);
        } catch (ValidationException $e) {
            $messages = $e->errors();
            $message = collect($messages)->flatten()->first() ?? 'Penghapusan tidak dapat dilanjutkan.';
            return redirect()->route('admin.peserta', ['status' => $wasFinished ? 'selesai' : 'aktif'])
                ->with('error', $message);
        }
    }

    private function destroyConfirmed(Request $request, User $peserta, bool $wasFinished)
    {
        $input = $request->validate([
            'konfirmasi_nis' => ['required', 'string', 'max:60'],
            'konfirmasi_permanen' => ['required', 'accepted'],
            'password' => ['required', 'string', 'max:1024'],
        ], [
            'konfirmasi_nis.*' => 'Identitas peserta tidak valid. Pilih kembali peserta yang akan dihapus.',
            'konfirmasi_permanen.*' => 'Setujui penghapusan permanen terlebih dahulu.',
            'password.*' => 'Masukkan kata sandi administrator yang valid.',
        ]);
        if (!Hash::check($input['password'], $request->user()->getAuthPassword())) {
            $this->reject('Kata sandi admin tidak sesuai.');
        }
        if (DB::getDriverName() !== 'mysql') $this->reject('Penghapusan belum dapat dilakukan. Hubungi pengelola sistem.', 'Unsupported database driver');
        $adminId = (int) $request->user()->id;
        $id = (int) $peserta->id;
        $paths = [];
        $certificateCount = 0;
        try {
            DB::transaction(function () use ($id, $adminId, $input, &$paths, &$certificateCount): void {
                $u = DB::table('users')->where('id', $id)->lockForUpdate()->first();
                if (!$u || $u->role !== 'peserta' || $id === $adminId) $this->reject('Akun peserta tidak ditemukan.');
                $pid = (int) $u->pengajuan_id;
                $p = DB::table('pengajuan_magang')->where('id', $pid)->lockForUpdate()->first();
                if (!$p || !hash_equals((string) $p->nis_nim, $input['konfirmasi_nis'])) {
                    $this->reject('NIM/NISN tidak cocok.');
                }
                /* Only these explicit participant-owned records may be removed. */
                $owned = [
                    'absensi'=>['user_id',$id],
                    'laporan_harian'=>['user_id',$id],
                    'pengajuan_izin'=>['user_id',$id],
                    'jadwal_khusus_peserta'=>['user_id',$id],
                    'password_reset_logs'=>['peserta_id',$id],
                    'whatsapp_logs'=>['pengajuan_id',$pid],
                    'sertifikat_pengajuan'=>['pengajuan_id',$pid],
                    'simpkl_revision_requests'=>['pengajuan_id',$pid],
                ];
                if (Schema::hasTable('jadwal_absensi_aturan')) $owned['jadwal_absensi_aturan'] = ['user_id', $id];
                $snapshot = ['users'=>[(array)$u], 'pengajuan_magang'=>[(array)$p]];
                $ids = ['users'=>[$id], 'pengajuan_magang'=>[$pid]];
                foreach ($owned as $table=>[$col,$value]) {
                    if (!Schema::hasTable($table) || !Schema::hasColumn($table,$col) || !Schema::hasColumn($table,'id')) {
                        $this->reject('Penghapusan belum dapat dilakukan. Hubungi pengelola sistem.', 'Invalid table structure: '.$table);
                    }
                    $snapshot[$table] = DB::table($table)->where($col,$value)->lockForUpdate()->get()->map(fn($r)=>(array)$r)->all();
                    $ids[$table] = array_column($snapshot[$table], 'id');
                }
                if (DB::table('sertifikat_pengajuan')->where('user_id',$id)->where('pengajuan_id','<>',$pid)->exists()) $this->reject('Sertifikat terhubung ke pengajuan lain.');
                foreach ($snapshot['sertifikat_pengajuan'] as $certificate) {
                    if ($certificate['user_id'] !== null && (int) $certificate['user_id'] !== $id) {
                        $this->reject('Sertifikat terhubung ke akun lain. Penghapusan dibatalkan.');
                    }
                }
                $certificateCount = count($ids['sertifikat_pengajuan']);
                if (!Schema::hasTable('sertifikat_verifikasi') || !Schema::hasColumn('sertifikat_verifikasi', 'sertifikat_id')) {
                    $this->reject('Penghapusan belum dapat dilakukan dengan aman. Hubungi pengelola sistem.', 'Invalid certificate verification structure');
                }
                $snapshot['sertifikat_verifikasi'] = DB::table('sertifikat_verifikasi')
                    ->whereIn('sertifikat_id', $ids['sertifikat_pengajuan'])->lockForUpdate()->get()->map(fn($r)=>(array)$r)->all();
                $ids['sertifikat_verifikasi'] = array_column($snapshot['sertifikat_verifikasi'], 'sertifikat_id');
                /* Revision records belong to the selected certificate and cascade on its deletion. */
                if (Schema::hasTable('sertifikat_revisi')) {
                    $snapshot['sertifikat_revisi'] = DB::table('sertifikat_revisi')->whereIn('sertifikat_id',$ids['sertifikat_pengajuan'])->lockForUpdate()->get()->map(fn($r)=>(array)$r)->all();
                    $ids['sertifikat_revisi'] = array_column($snapshot['sertifikat_revisi'],'id');
                }
                /* Delete all linked delivery rows; do not match by phone (may be shared). */
                $delivery = DB::table('whatsapp_delivery_logs')->where(function ($q) use ($pid,$ids) {
                    $q->where('pengajuan_id',$pid);
                    if ($ids['absensi']) $q->orWhereIn('absensi_id',$ids['absensi']);
                });
                $snapshot['whatsapp_delivery_logs'] = $delivery->lockForUpdate()->get()->map(fn($r)=>(array)$r)->all();
                $ids['whatsapp_delivery_logs'] = array_column($snapshot['whatsapp_delivery_logs'], 'id');
                foreach ($snapshot['whatsapp_delivery_logs'] as $row) {
                    if (($row['pengajuan_id'] !== null && (int)$row['pengajuan_id'] !== $pid) || ($row['absensi_id'] !== null && !in_array((int)$row['absensi_id'],array_map('intval',$ids['absensi']),true))) $this->reject('Riwayat WhatsApp terhubung ke peserta lain.');
                }
                /* Optional standard Laravel session/reset records, matched by exact user/email. */
                $extra = [];
                if (Schema::hasTable('sessions') && Schema::hasColumn('sessions','user_id')) {
                    $extra['sessions'] = ['user_id',$id];
                }
                if (!empty($u->email) && Schema::hasTable('password_reset_tokens') && Schema::hasColumn('password_reset_tokens','email')) {
                    $extra['password_reset_tokens'] = ['email',$u->email];
                }
                foreach ($extra as $table=>[$col,$value]) {
                    $snapshot[$table] = DB::table($table)->where($col,$value)->lockForUpdate()->get()->map(fn($r)=>(array)$r)->all();
                    if (Schema::hasColumn($table,'id')) $ids[$table] = array_column($snapshot[$table],'id');
                }
                $snapshot['riwayat_perubahan_jadwal'] = []; /* shared records are redacted, not deleted */
                /* Abort if a table is not transactional; never disable foreign key checks. */
                $engines = DB::select('SELECT TABLE_NAME AS table_name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
                $engineByTable = [];
                foreach ($engines as $row) $engineByTable[strtolower($row->table_name)] = strtolower((string)$row->engine);
                foreach (array_keys($snapshot) as $table) {
                    if (($engineByTable[$table]??'') !== 'innodb') $this->reject('Penghapusan belum dapat dilakukan dengan aman. Hubungi pengelola sistem.', 'Nontransactional table: '.$table);
                }
                /* Inspect real FK relations, including modules added since the source ZIP. */
                /* Unknown references with matching rows are blocked, rather than cascaded. */
                $allowed = [
                    'absensi:user_id:users', 'laporan_harian:user_id:users', 'pengajuan_izin:user_id:users',
                    'jadwal_khusus_peserta:user_id:users', 'jadwal_absensi_aturan:user_id:users', 'password_reset_logs:peserta_id:users',
                    'whatsapp_logs:pengajuan_id:pengajuan_magang', 'users:pengajuan_id:pengajuan_magang',
                    'whatsapp_delivery_logs:pengajuan_id:pengajuan_magang',
                    'whatsapp_delivery_logs:absensi_id:absensi',
                    'sertifikat_pengajuan:pengajuan_id:pengajuan_magang',
                    'sertifikat_pengajuan:user_id:users',
                    'sertifikat_revisi:sertifikat_id:sertifikat_pengajuan',
                    'sertifikat_verifikasi:sertifikat_id:sertifikat_pengajuan',
                    'sessions:user_id:users',
                    'simpkl_revision_requests:pengajuan_id:pengajuan_magang',
                ];
                $refs = DB::select('SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name, REFERENCED_TABLE_NAME AS parent_table, REFERENCED_COLUMN_NAME AS parent_column, TABLE_SCHEMA AS child_schema, REFERENCED_TABLE_SCHEMA AS parent_schema FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL');
                $db = DB::getDatabaseName();
                foreach ($refs as $ref) {
                    $parent = strtolower($ref->parent_table);
                    if ($ref->parent_schema !== $db || !isset($ids[$parent]) || !$ids[$parent]) continue;
                    if ($ref->child_schema !== $db) $this->reject('Data peserta masih memiliki keterkaitan yang belum dapat dihapus. Hubungi pengelola sistem.', 'Cross-database relation: '.$ref->table_name);
                    if (strtolower($ref->parent_column) !== 'id') $this->reject('Data peserta masih memiliki keterkaitan yang belum dapat dihapus. Hubungi pengelola sistem.', 'Additional relation: '.$ref->table_name.':'.$ref->column_name);
                    $key = strtolower($ref->table_name.':'.$ref->column_name.':'.$parent);
                    if (!in_array($key,$allowed,true) && DB::table($ref->table_name)->whereIn($ref->column_name,$ids[$parent])->lockForUpdate()->first()) {
                        $this->reject('Data peserta masih memiliki keterkaitan yang belum dapat dihapus. Hubungi pengelola sistem.', 'Unrecognized relation: '.$key);
                    }
                }
                /* Do not run deletes where custom SQL triggers may modify other data. */
                $triggers = DB::select('SELECT EVENT_OBJECT_TABLE AS table_name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()');
                foreach ($triggers as $trigger) {
                    if (array_key_exists(strtolower($trigger->table_name),$snapshot)) $this->reject('Penghapusan belum dapat dilakukan dengan aman. Hubungi pengelola sistem.', 'Database trigger: '.$trigger->table_name);
                }
                /* Additional application relations are not necessarily declared as FKs. */
                if (DB::table('users')->where('pengajuan_id',$pid)->where('id','<>',$id)->exists()) $this->reject('Pengajuan terhubung ke akun lain.');
                /* All known private upload references; never delete a file shared by another record. */
                $fileFields = [
                    'pengajuan_magang'=>['surat_pengantar'=>'surat-pengantar'],
                    'users'=>['profile_photo_path'=>'profile-photos'],
                    'absensi'=>['foto_masuk'=>'absensi-masuk','foto_pulang'=>'absensi-pulang','foto_kegiatan'=>'laporan-kegiatan'],
                    'laporan_harian'=>['foto_kegiatan'=>'laporan-kegiatan'],
                    'pengajuan_izin'=>['bukti_path'=>'pengajuan-izin'],
                ];
                $paths = [];
                foreach ($fileFields as $table=>$fields) {
                    foreach ($snapshot[$table] as $row) {
                        foreach ($fields as $col=>$prefix) {
                            $path = $row[$col] ?? null;
                            if (!$path) continue;
                            if (!is_string($path) || !preg_match('~^'.preg_quote($prefix,'~').'/[a-zA-Z0-9_-]+\\.[a-zA-Z0-9]+$~D',$path)) {
                                $this->reject('Berkas peserta belum dapat diproses. Hubungi pengelola sistem.', 'Invalid private file reference: '.$table.':'.$col);
                            }
                            $paths[$path] = true;
                        }
                    }
                }
                /* Check all known file fields, not just the field in which the path was found. */
                foreach (array_keys($paths) as $path) {
                    foreach ($fileFields as $table=>$fields) {
                        foreach ($fields as $col=>$prefix) {
                            if (!Schema::hasColumn($table,$col)) continue;
                            if (DB::table($table)->where($col,$path)->whereNotIn('id',$ids[$table])->exists()) {
                                unset($paths[$path]); /* shared file remains with its other owner */
                            }
                        }
                    }
                }
                /* Redact only this participant's attendance entries from shared schedule audit. */
                if ($ids['absensi']) {
                    DB::table('riwayat_perubahan_jadwal')->where('aksi','ubah_jadwal_berlaku_hari_ini')->lockForUpdate()->chunkById(100,function ($rows) use ($ids) {
                        foreach ($rows as $row) {
                            $data = json_decode((string)$row->sesudah,true,512,JSON_THROW_ON_ERROR);
                            if (!is_array($data) || !isset($data['perubahan_absensi']) || !is_array($data['perubahan_absensi'])) continue;
                            $entries = $data['perubahan_absensi'];
                            $data['perubahan_absensi'] = array_values(array_filter($entries,fn($entry)=>!in_array((int)($entry['sebelum']['id']??0),array_map('intval',$ids['absensi']),true)));
                            if (count($entries)!==count($data['perubahan_absensi'])) DB::table('riwayat_perubahan_jadwal')->where('id',$row->id)->update(['sesudah'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
                        }
                    });
                }
                foreach ($extra as $table=>[$col,$value]) DB::table($table)->where($col,$value)->delete();
                if ($ids['whatsapp_delivery_logs']) DB::table('whatsapp_delivery_logs')->whereIn('id',$ids['whatsapp_delivery_logs'])->delete();
                if ($ids['sertifikat_verifikasi']) {
                    $deleted = DB::table('sertifikat_verifikasi')->whereIn('sertifikat_id', $ids['sertifikat_verifikasi'])->delete();
                    if ($deleted !== count($ids['sertifikat_verifikasi'])) $this->reject('Data sertifikat berubah saat penghapusan. Silakan coba kembali.');
                }
                if (!empty($ids['sertifikat_revisi'])) {
                    $deleted = DB::table('sertifikat_revisi')->whereIn('sertifikat_id', $ids['sertifikat_pengajuan'])->whereIn('id', $ids['sertifikat_revisi'])->delete();
                    if ($deleted !== count($ids['sertifikat_revisi'])) $this->reject('Data sertifikat berubah saat penghapusan. Silakan coba kembali.');
                }
                foreach ($owned as $table=>[$col,$value]) {
                    if (!$ids[$table]) continue;
                    $deleted = DB::table($table)->where($col,$value)->whereIn('id',$ids[$table])->delete();
                    if ($deleted !== count($ids[$table])) {
                        $this->reject('Data peserta berubah saat penghapusan. Silakan coba kembali.');
                    }
                }
                if (DB::table('users')->where('id',$id)->where('role','peserta')->delete() !== 1
                    || DB::table('pengajuan_magang')->where('id',$pid)->delete() !== 1) {
                    $this->reject('Data berubah saat penghapusan. Transaksi dibatalkan.');
                }
            }, 1);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $this->reject('Data peserta belum berhasil dihapus. Silakan hubungi pengelola sistem.');
        }
        /* Database commit first; file storage is not transactional. Report any failure explicitly. */
        $failed = 0;
        foreach (array_keys($paths) as $path) {
            try {
                $disk = Storage::disk('local');
                $absolute = $disk->path($path);
                /* Refuse to follow symbolic links out of the private upload directory. */
                if (is_link($absolute) || is_link(dirname($absolute))) throw new \RuntimeException('Lokasi berkas tidak aman.');
                if ($disk->exists($path) && (!$disk->delete($path) || $disk->exists($path))) throw new \RuntimeException('Berkas masih ada.');
            } catch (\Throwable $e) {
                $failed++;
                Log::error('SIMPKL hapus berkas peserta gagal', ['path'=>$path]);
            }
        }
        Log::notice('SIMPKL hapus peserta permanen', ['admin_id'=>$adminId,'peserta_id'=>$id,'sertifikat_dihapus'=>$certificateCount,'file_cleanup_failed'=>$failed]);
        $redirect = redirect()->route('admin.peserta',['status'=>$wasFinished ? 'selesai' : 'aktif']);
        if ($failed) return $redirect->with('error', 'Data peserta telah dihapus, tetapi sebagian berkas belum berhasil dibersihkan. Hubungi pengelola sistem.');
        return $redirect->with('success','Data peserta berhasil dihapus.');
    }
}
