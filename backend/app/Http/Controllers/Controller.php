<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** per_page: bawaan sesuai endpoint, maksimal 50 (Modul Bagian 10.1). */
    protected function perPage(Request $request, int $default = 10): int
    {
        return max(1, min((int) $request->query('per_page', $default), 50));
    }

    protected function deleted()
    {
        return response()->json(['message' => 'Data berhasil dihapus.']);
    }
}
