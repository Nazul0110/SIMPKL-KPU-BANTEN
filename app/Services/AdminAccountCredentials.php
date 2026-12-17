<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AdminAccountCredentials
{
    public static function apply(User $admin, ?string $newEmail, #[\SensitiveParameter] ?string $newPassword): void
    {
        if ($admin->role !== 'admin') throw new \RuntimeException('Akun bukan administrator.');
        $oldEmail = $admin->email;
        if ($newEmail !== null) {
            if (User::where('email', $newEmail)->where('id', '!=', $admin->id)->exists()) {
                throw ValidationException::withMessages(['new_email' => 'Email sudah digunakan akun lain.']);
            }
            $admin->email = $newEmail;
        }
        if ($newPassword !== null) $admin->password = Hash::make($newPassword);
        $admin->setRememberToken(Str::random(60));
        $admin->save();
        DB::table('password_reset_tokens')->whereIn('email', array_values(array_filter([$oldEmail, $admin->email])))->delete();
    }
}
