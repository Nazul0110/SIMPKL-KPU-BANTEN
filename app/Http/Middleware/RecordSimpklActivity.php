<?php

namespace App\Http\Middleware;

use App\Services\SimpklActivity;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RecordSimpklActivity
{
    private const ACTIONS = [
        'admin.pengajuan.decide' => ['administrasi', 'Keputusan pengajuan disimpan', 'pengajuan', 'Pengajuan'],
        'admin.peserta.periode' => ['administrasi', 'Periode peserta diperbarui', 'peserta', 'Peserta'],
        'admin.peserta.nonaktifkan' => ['administrasi', 'Akun peserta dinonaktifkan', 'peserta', 'Peserta'],
        'admin.peserta.aktifkan' => ['administrasi', 'Akun peserta diaktifkan kembali', 'peserta', 'Peserta'],
        'admin.peserta.hapus' => ['administrasi', 'Peserta dihapus permanen', 'peserta', 'Peserta'],
        'admin.sertifikat.issue' => ['administrasi', 'Sertifikat diterbitkan', 'sertifikat', 'Sertifikat'],
        'admin.sertifikat.save' => ['administrasi', 'Data sertifikat disimpan', 'sertifikat', 'Sertifikat'],
        'admin.geolokasi.update' => ['pengaturan', 'Pengaturan lokasi absensi disimpan', null, 'Geo Lokasi'],
        'admin.sertifikat.settings' => ['pengaturan', 'Pengaturan sertifikat disimpan', null, 'Sertifikat'],
        'admin.whatsapp.save' => ['pengaturan', 'Pengaturan WhatsApp disimpan', null, 'WhatsApp'],
        'admin.whatsapp.pair.disconnect' => ['pengaturan', 'Koneksi WhatsApp diputuskan', null, 'WhatsApp'],
        'admin.whatsapp.archive' => ['pengaturan', 'Riwayat WhatsApp diarsipkan', null, 'WhatsApp'],
        'admin.whatsapp.archive.clear' => ['pengaturan', 'Arsip WhatsApp disembunyikan', null, 'WhatsApp'],
        'profil.password' => ['keamanan', 'Kata sandi diubah', null, 'Akun'],
        'password.wajib.submit' => ['keamanan', 'Kata sandi sementara diganti', null, 'Akun'],
        'aktivasi.submit' => ['keamanan', 'Akun peserta diaktivasi', null, 'Akun'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $name = $request->route()?->getName();
        $rule = self::ACTIONS[$name] ?? null;
        if (!$rule || $request->isMethodSafe()) return $next($request);
        $actor = $request->user();
        [$category, $action, $parameter, $subject] = $rule;
        $target = $parameter ? $request->route($parameter) : null;
        $id = $target instanceof Model ? $target->getKey() : $target;
        if (is_numeric($id)) $subject .= ' #'.(int) $id;
        $response = $next($request);
        if (!$response->isRedirection()) return $response;
        if (str_starts_with($name, 'admin.') && $actor?->role !== 'admin') return $response;
        $session = $request->session();
        $fresh = (array) $session->get('_flash.new', []);
        $success = in_array('success', $fresh, true) && !in_array('error', $fresh, true) && !in_array('errors', $fresh, true);
        $message = $session->get('success');
        if ($success && in_array($message, ['Tidak ada perubahan data sertifikat.', 'Sertifikat sebelumnya sudah diterbitkan.'], true)) return $response;
        if ($success) {
            if ($name === 'admin.pengajuan.decide' && $target instanceof Model) {
                $action = match ($request->input('status')) {
                    'diterima' => 'Pengajuan disetujui',
                    'ditolak' => 'Pengajuan ditolak',
                    'revisi' => 'Perbaikan pengajuan diminta',
                    default => $action,
                };
            }
            SimpklActivity::record($category, $action, $actor ?? $request->user(), $subject);
        } elseif ($name === 'admin.peserta.hapus' && in_array('error', $fresh, true) && $session->get('error') === 'Data peserta telah dihapus, tetapi sebagian berkas belum berhasil dibersihkan. Hubungi pengelola sistem.') {
            SimpklActivity::record($category, 'Peserta dihapus; berkas perlu ditangani', $actor, $subject, 'Perlu perhatian');
        }
        return $response;
    }
}
