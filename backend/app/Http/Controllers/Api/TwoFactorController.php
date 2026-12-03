<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\IssuesApiSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\TwoFactorRequest;
use App\Services\TwoFactorService;

/**
 * Tahap kedua login admin (lihat TwoFactorService). Semua endpoint publik:
 * yang membuktikan identitas adalah tiket dari /login, bukan token.
 */
class TwoFactorController extends Controller
{
    use IssuesApiSession;

    public function __construct(private TwoFactorService $twoFactor) {}

    /** Login biasa: kode 6 digit atau kode cadangan → token. */
    public function challenge(TwoFactorRequest $request)
    {
        $result = $this->twoFactor->verify(
            (string) $request->input('ticket'),
            $request->input('code'),
            $request->input('recovery_code'),
        );

        return response()->json([
            ...$this->session($result['user']),
            'recovery_codes_left' => $result['recovery_codes_left'],
        ]);
    }

    /** Aktivasi pertama: QR + kunci untuk aplikasi authenticator. */
    public function setup(TwoFactorRequest $request)
    {
        return response()
            ->json(['data' => $this->twoFactor->setup((string) $request->input('ticket'))])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Aktivasi pertama: kode pertama benar → 2FA aktif, 8 kode cadangan (sekali tampil), token. */
    public function confirm(TwoFactorRequest $request)
    {
        $result = $this->twoFactor->confirmSetup((string) $request->input('ticket'), (string) $request->input('code'));

        return response()
            ->json([
                ...$this->session($result['user']),
                'recovery_codes' => $result['recovery_codes'],
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
