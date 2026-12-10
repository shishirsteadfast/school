<?php

namespace App\Domains\Settings\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Models\AcademicSession;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchoolSettingsService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getPublicSettings(): array
    {
        $settings = SchoolSetting::query()
            ->where('is_public', true)
            ->orderBy('key')
            ->get()
            ->mapWithKeys(fn (SchoolSetting $setting) => [$setting->key => $setting->typedValue()])
            ->all();

        $logoPath = $settings['school.logo_path'] ?? null;
        $settings['school.logo_url'] = is_string($logoPath) && $logoPath !== '' && Storage::disk('public')->exists($logoPath)
            ? '/storage/'.ltrim($logoPath, '/')
            : '/images/school-logo.jpg';

        $sealPath = $settings['school.seal_path'] ?? null;
        $settings['school.seal_url'] = is_string($sealPath) && $sealPath !== '' && Storage::disk('public')->exists($sealPath)
            ? '/storage/'.ltrim($sealPath, '/')
            : null;

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAllSettings(): array
    {
        return SchoolSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->mapWithKeys(fn (SchoolSetting $setting) => [$setting->key => $setting->typedValue()])
            ->all();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $setting = SchoolSetting::query()->where('key', $key)->first();

        return $setting ? $setting->typedValue() : $default;
    }

    /**
     * Update known settings in a transaction with audit logging.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function updateMany(array $values, User $actor): array
    {
        return DB::transaction(function () use ($values, $actor) {
            $oldValues = [];
            $newValues = [];

            foreach ($values as $key => $rawValue) {
                $setting = SchoolSetting::query()->where('key', $key)->first();
                if (! $setting) {
                    continue;
                }

                $oldValues[$key] = $setting->typedValue();
                $serialized = $this->serializeValue($rawValue, $setting->type);

                $setting->update([
                    'value' => $serialized,
                    'updated_by' => $actor->id,
                ]);

                $newValues[$key] = $setting->fresh()?->typedValue();

                if ($key === 'academic.current_session_id' && $rawValue) {
                    $this->syncCurrentSession((int) $rawValue);
                }
            }

            if ($newValues !== []) {
                $this->auditLogger->log(
                    event: 'settings.updated',
                    actor: $actor,
                    oldValues: $oldValues,
                    newValues: $newValues,
                );
            }

            return $this->getAllSettings();
        });
    }

    public function storeBrandingFile(string $key, UploadedFile $file, User $actor): string
    {
        $allowedKeys = ['school.logo_path', 'school.seal_path'];
        if (! in_array($key, $allowedKeys, true)) {
            throw new \InvalidArgumentException("Unsupported branding setting key [{$key}].");
        }

        $extension = $file->extension() ?: 'png';
        $filename = str_replace('.', '_', $key).'_'.now()->format('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$extension;
        $path = $file->storeAs('branding', $filename, 'public');

        $setting = SchoolSetting::query()->firstOrCreate(
            ['key' => $key],
            ['group' => 'school', 'type' => 'file', 'is_public' => true],
        );

        $oldPath = $setting->value;
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $setting->update([
            'value' => $path,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'settings.branding_updated',
            actor: $actor,
            auditable: $setting,
            oldValues: [$key => $oldPath],
            newValues: [$key => $path],
        );

        return $path;
    }

    private function serializeValue(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'integer' => (string) (int) $value,
            'json' => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private function syncCurrentSession(int $sessionId): void
    {
        $session = AcademicSession::query()->find($sessionId);
        if (! $session) {
            return;
        }

        AcademicSession::query()->where('id', '!=', $sessionId)->update(['is_current' => false]);
        $session->update(['is_current' => true, 'status' => 'active']);
    }
}
