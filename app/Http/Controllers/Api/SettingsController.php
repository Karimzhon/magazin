<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->all(),
        ]);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        $this->settings->save($request->validated());

        return $this->show();
    }
}
