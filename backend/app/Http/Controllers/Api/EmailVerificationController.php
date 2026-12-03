<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;

/** Halaman Verifikasi Email: kirim ulang kode dan cocokkan kode dari email. */
class EmailVerificationController extends Controller
{
    public function __construct(private EmailOtpService $otp) {}

    public function send(Request $request)
    {
        $resendAfter = $this->otp->send($request->user());

        return response()->json([
            'message' => 'Kode baru sudah dikirim ke email Anda.',
            'resend_after' => $resendAfter,
        ]);
    }

    public function verify(VerifyEmailRequest $request)
    {
        $user = $this->otp->verify($request->user(), (string) $request->input('code'));

        return new UserResource($user->loadMissing('member'));
    }
}
