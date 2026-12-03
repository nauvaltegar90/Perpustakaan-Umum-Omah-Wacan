<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Anggota daftar mandiri belum bisa memakai area anggota sebelum memasukkan OTP dari email. */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Verifikasi email Anda dulu dengan kode yang kami kirim.',
                'code' => 'EMAIL_NOT_VERIFIED',
            ], 403);
        }

        return $next($request);
    }
}
