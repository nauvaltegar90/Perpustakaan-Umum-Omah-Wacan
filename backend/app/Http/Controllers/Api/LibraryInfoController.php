<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingService;

class LibraryInfoController extends Controller
{
    public function __construct(private SettingService $settings) {}

    /**
     * Publik: jam buka dan aturan pinjam yang perlu diketahui pengunjung sebelum
     * menjadi anggota. Besaran denda rusak/hilang tetap hanya untuk staf.
     */
    public function show()
    {
        return response()->json(['data' => [
            'opening_time' => $this->settings->time('opening_time'),
            'closing_time' => $this->settings->time('closing_time'),
            'loan_days' => $this->settings->int('loan_days'),
            'pickup_days' => $this->settings->int('pickup_days'),
            'max_books' => $this->settings->int('max_books'),
            'late_fine_per_day' => $this->settings->int('late_fine_per_day'),
        ]]);
    }
}
