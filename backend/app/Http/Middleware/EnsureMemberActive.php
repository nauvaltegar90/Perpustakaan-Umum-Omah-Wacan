<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;

/** BR-49: anggota inactive ditolak di seluruh endpoint bertanda M. */
class EnsureMemberActive
{
    public function handle(Request $request, Closure $next)
    {
        $member = $request->user()?->member;

        if ($member && $member->status !== Member::STATUS_ACTIVE) {
            return response()->json([
                'message' => 'Akun kamu sedang tidak aktif. Hubungi petugas Omah Wacan.',
                'code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        return $next($request);
    }
}
