<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureEmailVerified;
use App\Http\Middleware\EnsureMemberActive;
use App\Http\Middleware\EnsureRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di belakang proxy hosting (mis. Railway): TRUSTED_PROXIES=* agar url() memakai https
        // dan IP pengguna asli terbaca. Kosong (lokal) = tidak ada proxy yang dipercaya.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }

        $middleware->alias([
            'role' => EnsureRole::class,
            'member.active' => EnsureMemberActive::class,
            'email.verified' => EnsureEmailVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Pelanggaran aturan bisnis adalah balasan normal (409/422), bukan galat server.
        $exceptions->dontReport(BusinessRuleException::class);

        // Seluruh galat selalu JSON, tidak pernah halaman HTML (Modul Bagian 10.1-10.2).
        $exceptions->render(function (AuthenticationException $e, $request) {
            return response()->json(['message' => 'Tidak terautentikasi.'], 401);
        });

        $exceptions->render(function (AuthorizationException $e, $request) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Anda tidak memiliki akses ke fitur ini.',
            ], 403);
        });

        $exceptions->render(function (ValidationException $e, $request) {
            $first = $e->errors() !== [] ? current(current($e->errors())) : $e->getMessage();

            return response()->json(['message' => $first, 'errors' => $e->errors()], 422);
        });

        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, $request) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, $request) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429);
        });

        // AuthorizationException diubah Laravel menjadi HttpException sebelum sampai ke sini
        // (termasuk 404 dari LoanPolicy::denyAsNotFound), jadi ditangkap lewat interface-nya.
        $exceptions->render(function (HttpExceptionInterface $e, $request) {
            $message = match ($e->getStatusCode()) {
                403 => 'Anda tidak memiliki akses ke fitur ini.',
                404 => 'Data tidak ditemukan.',
                default => null,
            };

            return $message === null
                ? null
                : response()->json(['message' => $message], $e->getStatusCode());
        });

        // Jatuh terakhir: BusinessRuleException sudah punya render() sendiri dan
        // otomatis dipakai Laravel lebih dulu, jadi tidak perlu didaftarkan di sini.
        $exceptions->render(function (Throwable $e, $request) {
            if (config('app.debug')) {
                return null; // biarkan Laravel menampilkan detail galat saat pengembangan.
            }

            return response()->json(['message' => 'Terjadi gangguan pada server.'], 500);
        });
    })->create();
