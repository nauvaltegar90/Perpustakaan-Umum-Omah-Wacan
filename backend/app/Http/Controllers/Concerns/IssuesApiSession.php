<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Resources\UserResource;
use App\Models\User;

/** Membuat token Sanctum + data user: dipakai login biasa dan login lewat 2FA. */
trait IssuesApiSession
{
    /** D-01: token staf 12 jam, anggota 30 hari. */
    protected function session(User $user): array
    {
        $expiresAt = $user->isStaff() ? now()->addHours(12) : now()->addDays(30);
        $token = $user->createToken('api', ['*'], $expiresAt);

        return [
            'token' => $token->plainTextToken,
            'user' => new UserResource($user->loadMissing('member')),
        ];
    }
}
