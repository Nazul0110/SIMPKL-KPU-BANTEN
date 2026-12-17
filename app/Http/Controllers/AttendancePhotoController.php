<?php
namespace App\Http\Controllers;
use App\Models\Absensi;
use App\Services\PrivateDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
final class AttendancePhotoController extends Controller
{
    public function admin(Request $request, Absensi $absensi, string $jenis)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        return $this->photo($absensi, $jenis);
    }
    public function peserta(Request $request, Absensi $absensi, string $jenis)
    {
        abort_unless((int) $absensi->user_id === (int) $request->user()->id, 404);
        return $this->photo($absensi, $jenis);
    }
    private function photo(Absensi $absensi, string $jenis)
    {
        abort_unless(in_array($jenis, ['masuk','pulang'], true), 404);
        $path = $jenis === 'masuk' ? $absensi->foto_masuk : $absensi->foto_pulang;
        $mime = PrivateDocument::requireFile($path, 'absensi-'.$jenis);
        return Storage::disk('local')->response($path, 'foto-'.$jenis.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], 'inline');
    }
}
