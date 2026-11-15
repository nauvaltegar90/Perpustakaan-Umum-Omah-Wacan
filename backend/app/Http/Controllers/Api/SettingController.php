<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingRequest;
use App\Services\SettingService;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function show()
    {
        return response()->json(['data' => $this->settings->all()]);
    }

    public function update(UpdateSettingRequest $request)
    {
        return response()->json(['data' => $this->settings->update($request->validated())]);
    }
}
