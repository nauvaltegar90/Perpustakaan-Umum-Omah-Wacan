<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Login salah dijawab 422, bukan 401 (Modul Bagian 10.2). */
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.',
            ], 422);
        }

        if ($user->role === User::ROLE_MEMBER) {
            $user->loadMissing('member');

            if (! $user->member || $user->member->status !== Member::STATUS_ACTIVE) {
                return response()->json([
                    'message' => 'Akun kamu sedang tidak aktif. Hubungi petugas Omah Wacan.',
                    'code' => 'ACCOUNT_INACTIVE',
                ], 403);
            }
        }

        return response()->json($this->session($user));
    }

    /**
     * Daftar mandiri: akun anggota langsung aktif dan langsung masuk, tetapi
     * kartu identitas belum terverifikasi sampai dicek petugas di meja.
     */
    public function register(RegisterRequest $request, MemberService $members)
    {
        $member = $members->register($request->validated());

        return response()->json($this->session($member->user), 201);
    }

    /** D-01: token staf 12 jam, anggota 30 hari. */
    private function session(User $user): array
    {
        $expiresAt = $user->isStaff() ? now()->addHours(12) : now()->addDays(30);
        $token = $user->createToken('api', ['*'], $expiresAt);

        return [
            'token' => $token->plainTextToken,
            'user' => new UserResource($user->loadMissing('member')),
        ];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Anda berhasil keluar.']);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user()->loadMissing('member'));
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi lama tidak sesuai.'],
            ]);
        }

        $user->update(['password' => $request->new_password]);

        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $request->user()->member->update($request->only(['phone', 'address']));

        return new UserResource($request->user()->loadMissing('member'));
    }
}
