<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingService;

class LibraryInfoController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function show()
    {
        return response()->json(['data' => [
            'opening_time' => $this->settings->time('opening_time'),
            'closing_time' => $this->settings->time('closing_time'),
        ]]);
    }
}
