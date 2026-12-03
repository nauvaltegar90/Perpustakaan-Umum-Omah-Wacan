<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\IssuesApiSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Member;
use App\Models\User;
use App\Services\EmailOtpService;
use App\Services\LoginLockoutService;
use App\Services\MemberService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use IssuesApiSession;

    /** Login salah dijawab 422, bukan 401 (Modul Bagian 10.2). */
    public function login(LoginRequest $request, TwoFactorService $twoFactor, LoginLockoutService $lockout)
    {
        // Akun yang sedang dikunci ditolak sebelum sandi diperiksa (lihat LoginLockoutService).
        $lockout->ensureNotLocked($request->email);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            $left = $lockout->recordFailure($request->email); // melempar LOGIN_LOCKED bila kini terkunci

            return response()->json([
                'message' => $left === 1
                    ? 'Email atau kata sandi salah. Sisa 1 percobaan sebelum akun dikunci sementara.'
                    : 'Email atau kata sandi salah.',
                'attempts_left' => $left,
            ], 422);
        }

        $lockout->clear($request->email);

        if ($user->role === User::ROLE_MEMBER) {
            $user->loadMissing('member');

            if (! $user->member || $user->member->status !== Member::STATUS_ACTIVE) {
                return response()->json([
                    'message' => 'Akun kamu sedang tidak aktif. Hubungi petugas Omah Wacan.',
                    'code' => 'ACCOUNT_INACTIVE',
                ], 403);
            }
        }

        // Admin: sandi benar belum cukup. Tanpa token; tiket ini ditukar di /two-factor/*.
        if ($user->requiresTwoFactor()) {
            return response()->json(['two_factor' => $twoFactor->start($user)]);
        }

        return response()->json($this->session($user));
    }

    /**
     * Daftar mandiri: akun anggota langsung aktif dan langsung masuk, tetapi
     * kartu identitas belum terverifikasi sampai dicek petugas di meja.
     */
    public function register(RegisterRequest $request, MemberService $members, EmailOtpService $otp)
    {
        $member = $members->register($request->validated());

        // Akun tetap dibuat walau email gagal terkirim; pengguna bisa "Kirim ulang kode".
        try {
            $verification = ['sent' => true, 'resend_after' => $otp->send($member->user)];
        } catch (BusinessRuleException $e) {
            $verification = ['sent' => false, 'message' => $e->getMessage()];
        }

        return response()->json([
            ...$this->session($member->user),
            'email_verification' => $verification,
        ], 201);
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
