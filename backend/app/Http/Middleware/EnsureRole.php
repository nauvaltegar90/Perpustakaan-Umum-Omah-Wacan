<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Modul Lampiran B.5 — pewarisan Admin ditulis di route: role:admin,librarian. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (! $request->user() || ! in_array($request->user()->role, $roles, true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke fitur ini.',
            ], 403);
        }

        return $next($request);
    }
}
