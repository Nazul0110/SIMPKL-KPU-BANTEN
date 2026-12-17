<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppNotificationCatalog;
use App\Services\ActivityWeek;
use App\Services\ActivityArchiveCleanup;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Services\OperasionalXlsx;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminActivityController extends Controller
{
    private const TABS = ['administrasi' => 'Administrasi', 'pengaturan' => 'Pengaturan', 'whatsapp' => 'Pengiriman WhatsApp', 'keamanan' => 'Keamanan'];
    private const WA_STATUSES = ['Menunggu','Belum terkonfirmasi','Terkirim','Diterima','Dibaca','Gagal','Dilewati','Arsip uji','Tidak diketahui'];

    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate([
            'tab' => 'nullable|in:administrasi,pengaturan,whatsapp,keamanan',
            'q' => 'nullable|string|max:100',
            'mulai' => 'nullable|date_format:Y-m-d',
            'sampai' => ['nullable','date_format:Y-m-d', ...($request->filled('mulai') ? ['after_or_equal:mulai'] : [])],
            'status' => 'nullable|string|max:32',
            'arsip' => 'nullable|in:aktif,arsip',
            'metode' => 'nullable|in:manual,otomatis',
            'page' => 'nullable|integer|min:1|max:100000',
            'per_halaman' => 'nullable|in:5,20',
            'pekan' => ['nullable','regex:/^(semua|[0-9]{4}-[0-9]{2}-[0-9]{2})$/D'],
            'unduh' => 'nullable|in:xlsx',
        ]);
        $tab = $data['tab'] ?? 'administrasi';
        $archive = ($data['arsip'] ?? '') === 'arsip';
        $cutoff = ActivityWeek::currentCutoff();
        $statuses = match ($tab) {
            'whatsapp' => self::WA_STATUSES,
            'keamanan' => ['Berhasil','Ditolak'],
            'administrasi' => ['Berhasil','Perlu perhatian'],
            default => ['Berhasil'],
        };
        $status = in_array($data['status'] ?? '', $statuses, true) ? $data['status'] : '';
        $search = trim($data['q'] ?? '');
        $method = $tab === 'whatsapp' ? ($data['metode'] ?? '') : '';
        $query = $tab === 'whatsapp' ? $this->whatsapp($archive, $cutoff) : $this->activity($tab);
        $rows = DB::query()->fromSub($query, 'activity_rows');
        if ($tab !== 'whatsapp') $rows->where('waktu', $archive ? '<' : '>=', $cutoff);
        $weeks = [];
        $week = 'semua';
        if ($archive) {
            $weeks = (clone $rows)->selectRaw('DATE_SUB(DATE(waktu), INTERVAL WEEKDAY(waktu) DAY) AS pekan')
                ->distinct()->orderByDesc('pekan')->pluck('pekan')->filter()->values()->all();
            $week = $data['pekan'] ?? ((!empty($data['mulai']) || !empty($data['sampai'])) ? 'semua' : ($weeks[0] ?? 'semua'));
            if ($week !== 'semua') {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $week);
                abort_unless($date && $date->format('Y-m-d') === $week && $date->format('N') === '1', 422, 'Periode harus dimulai pada Senin.');
                if (!in_array($week, $weeks, true)) { $weeks[] = $week; rsort($weeks); }
                $end = $date->modify('+7 days')->format('Y-m-d');
                $rows->where('waktu', '>=', $week.' 00:00:00')->where('waktu', '<', $end.' 00:00:00');
            }
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $rows->where(function (Builder $q) use ($like) {
                $q->where('aksi', 'like', $like)->orWhere('pelaksana', 'like', $like)->orWhere('objek', 'like', $like);
            });
        }
        if (!empty($data['mulai'])) $rows->where('waktu', '>=', $data['mulai'].' 00:00:00');
        if (!empty($data['sampai'])) $rows->where('waktu', '<=', $data['sampai'].' 23:59:59');
        if ($status !== '') $rows->where('status', $status);
        if ($method !== '') $rows->where('metode', $method);
        $rows->orderByDesc('waktu')->orderBy('sumber')->orderByDesc('id');
        if (($data['unduh'] ?? '') === 'xlsx') {
            abort_unless($archive, 422, 'Unduhan tersedia pada arsip.');
            $records = (clone $rows)->limit(5001)->get();
            if ($records->count() > 5000) {
                return redirect()->route('admin.aktivitas', array_filter($request->only(['tab','arsip','pekan','q','mulai','sampai','status','metode','per_halaman'])))
                    ->with('error', 'Maksimal 5.000 riwayat per unduhan. Pilih pekan atau rentang tanggal yang lebih pendek.');
            }
            $export = $records->map(fn ($row) => [$row->waktu, $row->aksi, $tab === 'whatsapp' ? ucfirst($row->metode) : $row->pelaksana, $row->objek, $row->status]);
            return OperasionalXlsx::download('arsip-'.$tab.'-'.($week === 'semua' ? 'semua' : $week), 'Arsip Aktivitas', 'Arsip '.self::TABS[$tab], ['No.','Waktu (WIB)','Aktivitas', $tab === 'whatsapp' ? 'Metode' : 'Pelaksana','Objek','Status'], $export, [8,24,44,28,34,22], 'Pekan: '.$week.' | Sesuai filter', [], [], [5]);
        }
        $perPage = (int) ($data['per_halaman'] ?? 20);
        $pageMode = $perPage === 5 ? ['per_halaman' => 5] : [];
        $entries = $rows->paginate($perPage)->appends($request->only(['tab','q','mulai','sampai','status','arsip','metode']) + ($archive ? ['pekan' => $week] : []) + $pageMode);
        if ($perPage === 5) $entries->fragment('activity-list');
        return response()->view('admin.aktivitas', [
            'pageMode' => $pageMode, 'tabs' => self::TABS, 'tab' => $tab, 'entries' => $entries, 'statuses' => $statuses,
            'status' => $status, 'search' => $search, 'archive' => $archive, 'method' => $method, 'weeks' => $weeks, 'week' => $week, 'cutoff' => $cutoff,
            'mulai' => $data['mulai'] ?? '', 'sampai' => $data['sampai'] ?? '',
        ])->header('Cache-Control', 'private, no-store');
    }

    public function clearWeek(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate([
            'tab' => 'required|in:administrasi,pengaturan,whatsapp,keamanan',
            'pekan' => 'required|date_format:Y-m-d',
            'password' => 'required|string|max:255',
            'alasan' => 'required|string|min:5|max:100',
            'konfirmasi' => 'accepted',
        ]);
        $tab = $data['tab'];
        $week = $data['pekan'];
        try { [$start, $end] = ActivityArchiveCleanup::period($week); }
        catch (\InvalidArgumentException $e) { throw ValidationException::withMessages(['pekan'=>$e->getMessage()]); }
        $result = DB::transaction(function () use ($request, $data, $tab, $week, $start, $end) {
            $admin = DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($admin && $admin->role === 'admin' && $admin->is_active, 403);
            if (!Hash::check($data['password'], $admin->password)) {
                throw ValidationException::withMessages(['password'=>'Kata sandi administrator tidak sesuai.']);
            }
            try { $count = ActivityArchiveCleanup::purge(DB::connection(), $tab, $week, ActivityWeek::currentCutoff()); }
            catch (\InvalidArgumentException $e) { throw ValidationException::withMessages(['pekan'=>$e->getMessage()]); }
            if (!$count) return 0;
            $now = now();
            $actor = mb_substr('Admin · '.$admin->name, 0, 180);
            DB::table('simpkl_activity_events')->insert([
                'category'=>'keamanan', 'action'=>'Arsip dihapus permanen', 'actor'=>$actor,
                'subject'=>mb_substr(self::TABS[$tab].' · '.$week.' · '.$count.' catatan · '.trim($data['alasan']), 0, 180),
                'status'=>'Berhasil', 'created_at'=>$now,
            ]);
            return $count;
        }, 3);
        return redirect()->route('admin.aktivitas', ['tab'=>$tab,'arsip'=>'arsip','pekan'=>$week])
            ->with('success', $result ? 'Arsip periode terpilih berhasil dihapus permanen.' : 'Tidak ada riwayat yang dapat dihapus pada periode ini.');
    }

    private function activity(string $tab): Builder
    {
        $query = DB::table('simpkl_activity_events as a')->where('a.category', $tab);
        if ($tab === 'keamanan') {
            $query->leftJoin('password_reset_logs as rr', 'rr.id', '=', 'a.reset_log_ref')
                ->leftJoin('users as rp', 'rp.id', '=', 'rr.peserta_id')
                ->leftJoin('pengajuan_magang as pm', 'pm.id', '=', 'rp.pengajuan_id');
            $query->selectRaw("'audit' AS sumber, a.id, a.created_at AS waktu, a.action AS aksi, a.actor AS pelaksana, COALESCE(CONCAT(rp.name, COALESCE(CONCAT(' · ', pm.nis_nim), '')), a.subject) AS objek, a.status");
        } else {
            $query->selectRaw("'audit' AS sumber, a.id, a.created_at AS waktu, a.action AS aksi, a.actor AS pelaksana, a.subject AS objek, a.status");
        }
        if ($tab === 'pengaturan') {
            $schedule = DB::table('riwayat_perubahan_jadwal as r')->leftJoin('users as u', 'u.id', '=', 'r.admin_id')
                ->selectRaw("'jadwal' AS sumber, r.id, r.created_at AS waktu, CASE r.aksi WHEN 'kalender_libur_tambah' THEN 'Hari libur ditambahkan' WHEN 'kalender_libur_ubah' THEN 'Hari libur diperbarui' WHEN 'kalender_libur_hapus' THEN 'Hari libur dihapus' WHEN 'kalender_kerja_tambah' THEN 'Hari kerja khusus ditambahkan' WHEN 'kalender_kerja_ubah' THEN 'Hari kerja khusus diperbarui' WHEN 'kalender_kerja_hapus' THEN 'Hari kerja khusus dibatalkan' WHEN 'ubah_jam_laporan' THEN 'Jam pembukaan laporan diperbarui' WHEN 'ubah_jadwal_berlaku_hari_ini' THEN 'Jadwal diterapkan untuk hari ini' WHEN 'ubah_jadwal_bersama' THEN 'Jadwal absensi diperbarui' ELSE 'Perubahan jadwal absensi' END AS aksi, COALESCE(CONCAT('Admin · ', u.name), 'Administrator') AS pelaksana, CASE WHEN r.aksi LIKE 'kalender_%' THEN CONCAT('Kalender Kerja · ', r.target) WHEN r.aksi = 'ubah_jam_laporan' AND JSON_VALID(r.sebelum) AND JSON_VALID(r.sesudah) THEN CONCAT('Laporan Kegiatan · ', COALESCE(JSON_UNQUOTE(JSON_EXTRACT(r.sebelum, '$.jam_laporan')), '—'), ' → ', COALESCE(JSON_UNQUOTE(JSON_EXTRACT(r.sesudah, '$.jam_laporan')), '—'), ' WIB') ELSE 'Pengaturan Waktu Absensi' END AS objek, 'Berhasil' AS status");
            $query->unionAll($schedule);
        }
        if ($tab === 'keamanan') {
            $resets = DB::table('password_reset_logs as r')->leftJoin('users as u', 'u.id', '=', 'r.admin_id')
                ->leftJoin('users as rp', 'rp.id', '=', 'r.peserta_id')->leftJoin('pengajuan_magang as pm', 'pm.id', '=', 'rp.pengajuan_id')
                ->whereNotExists(function (Builder $q) { $q->selectRaw('1')->from('simpkl_activity_events as a')->whereColumn('a.reset_log_ref', 'r.id'); })
                ->selectRaw("'reset' AS sumber, r.id, r.created_at AS waktu, 'Kata sandi peserta direset' AS aksi, COALESCE(CONCAT('Admin · ', u.name), 'Administrator') AS pelaksana, COALESCE(CONCAT(rp.name, COALESCE(CONCAT(' · ', pm.nis_nim), '')), CONCAT('Peserta #', r.peserta_id)) AS objek, 'Berhasil' AS status");
            $query->unionAll($resets);
        }
        return $query;
    }

    private function whatsapp(bool $archive, string $cutoff): Builder
    {
        $types = ['manual' => 'Pesan manual', 'pesan_manual' => 'Pesan manual', 'kartu_kontak' => 'Kartu kontak'];
        foreach (WhatsAppNotificationCatalog::groups() as $group) $types += $group;
        $labelSql = 'CASE l.jenis ';
        $bindings = [];
        foreach ($types as $key => $label) { $labelSql .= 'WHEN ? THEN ? '; $bindings[] = $key; $bindings[] = $label; }
        $labelSql .= "ELSE 'Notifikasi WhatsApp' END";
        $statusSql = "CASE WHEN l.status = 'terkirim_ke_api' THEN CASE l.waha_ack WHEN -1 THEN 'Gagal' WHEN 0 THEN 'Menunggu' WHEN 1 THEN 'Terkirim' WHEN 2 THEN 'Diterima' WHEN 3 THEN 'Dibaca' WHEN 4 THEN 'Dibaca' ELSE 'Belum terkonfirmasi' END WHEN l.status IN ('menunggu', 'diproses') THEN 'Menunggu' WHEN l.status = 'gagal' THEN 'Gagal' WHEN l.status = 'dilewati' THEN 'Dilewati' WHEN l.status = 'simulasi' THEN 'Arsip uji' ELSE 'Tidak diketahui' END";
        $build = function (string $table, string $source) use ($archive, $cutoff, $labelSql, $bindings, $statusSql) {
            $q = DB::table($table.' as l')->leftJoin('pengajuan_magang as p', 'p.id', '=', 'l.pengajuan_id')
                ->selectRaw("'$source' AS sumber, l.id, l.created_at AS waktu, $labelSql AS aksi, 'Layanan WhatsApp' AS pelaksana, COALESCE(p.nama, 'Peserta tidak ditemukan') AS objek, $statusSql AS status, CASE WHEN l.jenis IN ('manual','pesan_manual') THEN 'manual' ELSE 'otomatis' END AS metode, l.status AS wa_status, l.waha_ack AS wa_ack, l.pesan_error AS wa_reason, l.updated_at AS wa_updated", $bindings);
            if ($source === 'delivery') $q->where('l.status','!=',ActivityArchiveCleanup::KEY_ONLY);
            ActivityWeek::partition($q, $archive, $cutoff, 'l.');
            return $q;
        };
        return $build('whatsapp_delivery_logs', 'delivery')->unionAll($build('whatsapp_logs', 'legacy'));
    }
}
