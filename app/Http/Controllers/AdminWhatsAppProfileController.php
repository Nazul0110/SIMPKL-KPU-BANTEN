<?php
namespace App\Http\Controllers;

use App\Models\WhatsAppSetting;
use App\Services\WahaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class AdminWhatsAppProfileController extends Controller
{
    public function update(Request $request,WahaClient $client)
    {
        $data=$request->validate([
            'profile_name'=>['required','string','min:3','max:90','not_regex:/[\r\n]/'],
            'profile_number'=>['required','string','regex:/^[0-9]{8,20}$/D'],
            'profile_confirm'=>['accepted'],
            'profile_photo'=>['nullable','image','mimes:jpg,jpeg,png','max:2048','dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000'],
        ]);
        $back=fn()=>redirect()->route('admin.whatsapp',['tab'=>'koneksi']);
        $lock=Cache::store('file')->lock('simpkl-wa-sender-v654',90);
        if (!$lock->get()) return $back()->with('error','Koneksi sedang diproses. Coba kembali.');
        $nameDone=false;
        try {
            $setting=WhatsAppSetting::active();
            $key=$client->effectiveApiKey($setting);
            $sender=$client->senderForSession($key,$setting->session);
            if ($sender['number']!==$setting->sender_number || $sender['number']!==$data['profile_number']) return $back()->with('error','Nomor pengirim berubah. Periksa koneksi terlebih dahulu.');
            $name=trim($data['profile_name']);
            if (mb_strlen($name)<3) return $back()->with('error','Nama profil tidak valid.');
            $client->updateProfileName($key,$setting->session,$name);
            $nameDone=true;
            $setting->display_name=$name;
            $setting->save();
            if ($request->hasFile('profile_photo')) {
                $photo=$request->file('profile_photo');
                $bytes=file_get_contents($photo->getRealPath());
                if (!is_string($bytes)) throw new \RuntimeException('Foto tidak dapat dibaca.');
                $client->updateProfilePicture($key,$setting->session,(string)$photo->getMimeType(),$bytes);
            }
            return $back()->with('success','Profil WhatsApp berhasil diperbarui.');
        } catch (\Throwable $e) {
            return $back()->with('error',$nameDone?'Nama profil berhasil dikirim ke WhatsApp. Foto atau penyimpanan belum berhasil; periksa profil sebelum mencoba lagi.':'Profil belum berhasil diperbarui. Periksa koneksi dan dukungan WhatsApp.');
        } finally { $lock->release(); }
    }
}
