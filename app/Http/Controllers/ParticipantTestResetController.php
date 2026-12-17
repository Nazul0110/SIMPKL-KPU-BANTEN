<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

final class ParticipantTestResetController extends Controller
{
    public function show(Request $request, User $peserta): never
    {
        abort(404);
    }

    public function reset(Request $request, User $peserta): never
    {
        abort(404);
    }
}
