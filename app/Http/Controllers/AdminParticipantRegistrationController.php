<?php

namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\ApprovalLock;
use App\Services\ParticipantIdentity;
use App\Services\WhatsAppService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Services\SimpklActivity;
use App\Services\JadwalAbsensiService;
use App\Services\WorkCalendar;
use App\Support\ParticipantContacts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AdminParticipantRegistrationController extends Controller
{
    public function create(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        return response()->view('admin.peserta-tambah')->header('Cache-Control','private, no-store');
    }

    public function store(Request $request, WhatsAppService $wa)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $today = today('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'nama'=>['required','string','max:180'],
            'nis_nim'=>['required','string','max:50'],
            'jenis'=>['required',Rule::in(['Magang','PKL'])],
            'instansi_pendidikan'=>['required','string','max:180'],
            'jurusan'=>['required','string','max:180'],
            'email'=>['nullable','email','max:180'],
            'whatsapp'=>['required','string','max:25'],
            'whatsapp_alternatif'=>['nullable','string','max:25'],
            'tanggal_mulai'=>['required','date_format:Y-m-d','before_or_equal:'.$today],
            'tanggal_selesai'=>['required','date_format:Y-m-d','after:tanggal_mulai','after_or_equal:'.$today],
            'mulai_digital'=>['required','date_format:Y-m-d','after_or_equal:'.$today,'after_or_equal:tanggal_mulai','before_or_equal:tanggal_selesai'],
            'surat_pengantar'=>['required','file','mimes:pdf','max:4096'],
            'persetujuan'=>['accepted'],
        ]);
        $data['nis_nim'] = ParticipantIdentity::normalize($data['nis_nim']);
        ParticipantIdentity::assertFormat($data['jenis'],$data['nis_nim']);
        ParticipantIdentity::assertAvailable($data['nis_nim']);
        $data = array_merge($data,ParticipantContacts::validatePair($data['whatsapp'],$data['whatsapp_alternatif'] ?? null));
        $path = $request->file('surat_pengantar')->store('surat-pengantar','local');
        if (!$path) return back()->withInput()->with('error','Surat pengantar gagal disimpan.');
        try {
            $user = ApprovalLock::run(DB::connection(),function () use ($data,$path,$request,$today) {
                ParticipantIdentity::assertAvailable($data['nis_nim']);
                $email = $data['email'] ?? null;
                if ($email && User::where('email',$email)->exists()) throw ValidationException::withMessages(['email'=>'Email sudah digunakan oleh akun lain.']);
                $p = PengajuanMagang::create([
                    'nama'=>$data['nama'],'nis_nim'=>$data['nis_nim'],'jenis'=>$data['jenis'],
                    'instansi_pendidikan'=>$data['instansi_pendidikan'],'jurusan'=>$data['jurusan'],
                    'email'=>$email,'whatsapp'=>$data['whatsapp'],'whatsapp_alternatif'=>$data['whatsapp_alternatif'],
                    'tanggal_mulai'=>$data['tanggal_mulai'],'tanggal_selesai'=>$data['tanggal_selesai'],'mulai_digital'=>$data['mulai_digital'],
                    'surat_pengantar'=>$path,'status'=>'diterima','consent_at'=>now(),'reviewed_at'=>now(),'reviewed_by'=>$request->user()->id,
                    'catatan_admin'=>'Registrasi peserta berjalan oleh administrator.',
                ]);
                $p->update(['kode'=>'SIMPKL-'.now()->format('Y').'-'.str_pad((string)$p->id,5,'0',STR_PAD_LEFT)]);
                $u = User::create(['name'=>$p->nama,'username'=>'pkl'.str_pad((string)$p->id,5,'0',STR_PAD_LEFT),
                    'email'=>$email,'password'=>Str::random(48),'role'=>'peserta','is_active'=>false,'pengajuan_id'=>$p->id,
                    'must_change_password'=>false] + User::newActivationToken());
                if ($data['mulai_digital'] === $today && WorkCalendar::isWorkday(today('Asia/Jakarta'))) {
                    $clock = now('Asia/Jakarta');
                    $schedule = app(JadwalAbsensiService::class);
                    if ($clock->greaterThan($schedule->batasMasuk($schedule->aturan($u->load('pengajuan'),$clock),$clock))) {
                        throw ValidationException::withMessages(['mulai_digital'=>'Batas absen masuk hari ini sudah lewat. Pilih hari berikutnya agar peserta tidak dianggap lupa absen.']);
                    }
                }
                return $u;
            });
            ParticipantIdentity::assertLockResult($user);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        SimpklActivity::record('administrasi','Peserta berjalan didaftarkan',$request->user(),'Peserta #'.$user->id);
        $message = 'Peserta berhasil ditambahkan. Akun menunggu aktivasi.';
        try {
            $log = $wa->sendDecision($user->pengajuan()->firstOrFail());
            $message .= ' Status WhatsApp: '.\App\Services\WahaReceipt::display($log->status, $log->waha_ack === null ? null : (int) $log->waha_ack)[0].'.';
            if ($log->status === 'gagal') $message .= ' '.$log->pesan_error.' Tautan tersedia pada detail pengajuan.';
        } catch (\Throwable $e) {
            Log::warning('Notifikasi aktivasi peserta belum dapat dipastikan.', ['pengajuan_id'=>$user->pengajuan_id,'jenis'=>get_class($e)]);
            $message .= ' Pengiriman WhatsApp belum dapat dipastikan. Periksa riwayat sebelum mengirim ulang.';
        }
        return redirect()->route('admin.pengajuan.show', $user->pengajuan_id)->with('success', $message);
    }
}
