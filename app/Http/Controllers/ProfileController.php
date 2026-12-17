<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $user->loadMissing('pengajuan');
        return view('auth.profile-show', compact('user'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin', 403); 
        if ($user->role === 'admin') {
            $data = $request->validate([
                'name' => ['required', 'string', 'min:3', 'max:120'],
                'whatsapp' => ['nullable', 'regex:/^\+?[0-9]{10,16}$/'],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'whatsapp.regex' => 'Nomor WhatsApp harus 10–16 angka.',
            ]);
            $user->forceFill([
                'name' => trim($data['name']),
                'profile_phone' => $data['whatsapp'] ?? null,
            ])->save();
        } else {
            /* NIM/NISN, nama resmi, instansi, jenis, dan periode sengaja tidak dapat diedit sendiri. */
            $data = $request->validate([
                'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
                'whatsapp' => ['required', 'regex:/^\+?[0-9]{10,16}$/'],
            ], [
                'email.email' => 'Format email tidak sesuai.',
                'email.unique' => 'Email sudah digunakan akun lain.',
                'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
                'whatsapp.regex' => 'Nomor WhatsApp harus 10–16 angka.',
            ]);
            DB::transaction(function () use ($user, $data): void {
                $user->forceFill([
                    'email' => ($data['email'] ?? null) ?: null,
                    'profile_phone' => $data['whatsapp'],
                ])->save();
                if ($user->pengajuan) {
                    /* Menjaga data kontak penerima WA di pengajuan tetap sesuai kontak peserta. */
                    $user->pengajuan->update([
                        'email' => ($data['email'] ?? null) ?: null,
                        'whatsapp' => $data['whatsapp'],
                    ]);
                }
            });
        }
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function uploadPhoto(Request $request)
    {
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
                'dimensions:min_width=80,min_height=80,max_width=4096,max_height=4096'],
        ], [
            'photo.required' => 'Pilih foto terlebih dahulu.',
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.mimes' => 'Gunakan JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Ukuran gambar harus antara 80 dan 4096 piksel.',
        ]);
        $user = $request->user();
        $previous = $user->profile_photo_path;
        $new = $data['photo']->store('profile-photos', 'local');
        if (!$new) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Silakan ulangi.']);
        }
        try {
            $user->forceFill(['profile_photo_path' => $new])->save();
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($new);
            throw $e;
        }
        if ($previous && str_starts_with($previous, 'profile-photos/')) {
            Storage::disk('local')->delete($previous);
        }
        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function deletePhoto(Request $request)
    {
        $user = $request->user();
        $previous = $user->profile_photo_path;
        $user->forceFill(['profile_photo_path' => null])->save();
        if ($previous && str_starts_with($previous, 'profile-photos/')) {
            Storage::disk('local')->delete($previous);
        }
        return back()->with('success', 'Foto profil dihapus.');
    }

    public function photo(Request $request, User $user)
    {
        abort_unless($request->user()->id === $user->id || $request->user()->role === 'admin', 403);
        $path = $user->profile_photo_path;
        $mime = \App\Services\PrivateDocument::requireFile($path, 'profile-photos');
        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
