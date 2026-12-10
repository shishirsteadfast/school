<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest;
use App\Http\Requests\Api\V1\Settings\UploadBrandingRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SchoolSettingsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SchoolSettingsService $settingsService,
    ) {}

    public function publicIndex(): JsonResponse
    {
        return $this->success($this->settingsService->getPublicSettings());
    }

    public function index(): JsonResponse
    {
        return $this->success($this->settingsService->getAllSettings());
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $updated = $this->settingsService->updateMany(
            values: $request->validated('settings'),
            actor: $request->user(),
        );

        return $this->success($updated, __('Settings updated successfully.'));
    }

    public function uploadBranding(UploadBrandingRequest $request): JsonResponse
    {
        $path = $this->settingsService->storeBrandingFile(
            key: $request->string('key')->toString(),
            file: $request->file('file'),
            actor: $request->user(),
        );

        return $this->success([
            'key' => $request->string('key')->toString(),
            'path' => $path,
        ], __('Branding file uploaded successfully.'));
    }
}
