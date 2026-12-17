<?php

namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Services\WhatsAppService;
use App\Support\IndonesianPhone;
use App\Support\ParticipantContacts;
use App\Services\ParticipantIdentity;
use App\Services\ApprovalLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    public function create()
    {
        return view('pengajuan.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'nis_nim' => ['required', 'string', 'max:50'],
            'jenis' => ['required', Rule::in(['PKL', 'Magang'])],
            'instansi_pendidikan' => ['required', 'string', 'max:180'],
            'jurusan' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:180'],
            'whatsapp' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (!IndonesianPhone::normalize($value)) $fail('Nomor WhatsApp tidak valid. Gunakan 08..., 628..., atau +628...');
            }],
            'whatsapp_alternatif' => ['nullable', 'string', 'max:25'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'alasan' => ['nullable', 'string', 'max:1500'],
            'surat_pengantar' => ['required', 'file', 'mimes:pdf', 'max:4096'],
            'persetujuan' => ['accepted'],
        ]);
        $data['nis_nim'] = ParticipantIdentity::normalize($data['nis_nim']);
        ParticipantIdentity::assertFormat($data['jenis'], $data['nis_nim']);
        ParticipantIdentity::assertAvailable($data['nis_nim']);
        $contacts = ParticipantContacts::validatePair($data['whatsapp'], $data['whatsapp_alternatif'] ?? null);
        $data = array_merge($data, $contacts);
        $filePath = $request->file('surat_pengantar')->store('surat-pengantar', 'local');
        if (!$filePath) return back()->withInput()->with('error', 'Surat pengantar gagal disimpan. Silakan coba kembali.');
        try {
            $pengajuan = ApprovalLock::run(DB::connection(), function () use ($data, $filePath) {
                ParticipantIdentity::assertAvailable($data['nis_nim']);
                $pengajuan = PengajuanMagang::create([
                    'nama' => $data['nama'], 'nis_nim' => $data['nis_nim'], 'jenis' => $data['jenis'],
                    'instansi_pendidikan' => $data['instansi_pendidikan'], 'jurusan' => $data['jurusan'],
                    'email' => $data['email'] ?? null,
                    'whatsapp' => $data['whatsapp'],
                    'whatsapp_alternatif' => $data['whatsapp_alternatif'],
                    'tanggal_mulai' => $data['tanggal_mulai'], 'tanggal_selesai' => $data['tanggal_selesai'],
                    'alasan' => $data['alasan'] ?? null,
                    'surat_pengantar' => $filePath, 'status' => 'menunggu',
                    'consent_at' => now(),
                ]);
                $pengajuan->update(['kode' => 'SIMPKL-'.now()->format('Y').'-'.str_pad((string)$pengajuan->id, 5, '0', STR_PAD_LEFT)]);
                return $pengajuan;
            });
            ParticipantIdentity::assertLockResult($pengajuan);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($filePath);
            throw $e;
        }
        /* Pesan konfirmasi pengajuan (bukan keputusan diterima oleh KPU). */
        /* Gangguan API tidak boleh membatalkan pengajuan yang sudah tersimpan. */
        try {
            app(WhatsAppService::class)->sendSubmission($pengajuan->fresh());
        } catch (\Throwable $e) {
            Log::warning('Notifikasi pengajuan belum dapat diproses', ['pengajuan_id' => $pengajuan->id]);
        }
        \App\Services\SimpklActivity::record('administrasi', 'Pendaftaran diterima sistem', null, 'Pengajuan #'.$pengajuan->id, 'Berhasil', null, 'Pendaftar');
        return redirect()->route('pengajuan.sukses')->with('pengajuan_berhasil', true);
    }

    public function success(Request $request)
    {
        /* Halaman hanya boleh ditampilkan setelah formulir berhasil disimpan. */
        if (!$request->session()->get('pengajuan_berhasil')) {
            return redirect()->route('pengajuan.create');
        }
        return view('pengajuan.success');
    }

    public function checkPage()
    {
        return view('pengajuan.check');
    }

    public function check(Request $request)
    {
        $input = $request->validate([
            'kode' => ['required', 'string', 'max:40'],
            'whatsapp' => ['required', 'string', 'max:25'],
        ]);
        $kode = strtoupper(trim($input['kode']));
        $phone = IndonesianPhone::normalize($input['whatsapp']);
        $pengajuan = $phone ? PengajuanMagang::where('kode', $kode)->first() : null;

        /* Bandingkan setelah keduanya dinormalisasi, termasuk data lama yang */
        /* mungkin masih menyimpan nomor sebagai 08... atau +62... */
        if (!$pengajuan || !hash_equals($phone, IndonesianPhone::normalize($pengajuan->whatsapp) ?? '')) {
            return back()->withErrors(['kode' => 'Kode pengajuan atau nomor WhatsApp tidak sesuai. Pastikan nomor sama dengan yang didaftarkan.'])->onlyInput('kode');
        }
        $request->session()->put('pengajuan_check_id', $pengajuan->id);
        $request->session()->put('pengajuan_check_phone', $phone);
        return redirect()->route('pengajuan.hasil');
    }

    private function pengajuanFromSession(Request $request): PengajuanMagang
    {
        $id = $request->session()->get('pengajuan_check_id');
        $phone = $request->session()->get('pengajuan_check_phone');
        abort_unless($id && $phone, 404);
        $pengajuan = PengajuanMagang::findOrFail($id);
        abort_unless(hash_equals((string) $phone, IndonesianPhone::normalize($pengajuan->whatsapp) ?? ''), 404);
        return $pengajuan;
    }

    public function result(Request $request)
    {
        $pengajuan = $this->pengajuanFromSession($request);
        $waTerakhir = $pengajuan->whatsappLogs()->latest()->first();
        return view('pengajuan.result', compact('pengajuan', 'waTerakhir'));
    }

    public function revision(Request $request)
    {
        $pengajuan = $this->pengajuanFromSession($request);
        abort_unless($pengajuan->status === 'revisi', 404);
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'surat_pengantar' => ['nullable', 'file', 'mimes:pdf', 'max:4096'],
        ]);
        $old = null;
        if ($request->hasFile('surat_pengantar')) {
            $new = $request->file('surat_pengantar')->store('surat-pengantar', 'local');
            $old = $pengajuan->surat_pengantar;
            $pengajuan->surat_pengantar = $new;
        }
        $pengajuan->fill([
            'tanggal_mulai' => $data['tanggal_mulai'], 'tanggal_selesai' => $data['tanggal_selesai'],
            'status' => 'menunggu', 'catatan_admin' => null, 'reviewed_at' => null, 'reviewed_by' => null,
        ])->save();
        if ($old) Storage::disk('local')->delete($old);
        
        try {
            app(WhatsAppService::class)->sendSubmission($pengajuan->fresh());
        } catch (\Throwable $e) {
            Log::warning('Notifikasi perbaikan pengajuan belum dapat diproses', ['pengajuan_id' => $pengajuan->id]);
        }
        return redirect()->route('pengajuan.hasil')->with('success', 'Perbaikan pengajuan berhasil dikirim.');
    }
}
