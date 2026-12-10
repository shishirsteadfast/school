<?php

namespace App\Domains\Academic\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcademicSessionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): AcademicSession
    {
        return DB::transaction(function () use ($data, $actor) {
            $isCurrent = (bool) ($data['is_current'] ?? false);

            if ($isCurrent) {
                AcademicSession::query()->where('is_current', true)->update(['is_current' => false]);
            }

            $session = AcademicSession::create([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_current' => $isCurrent,
                'status' => $isCurrent ? 'active' : ($data['status'] ?? 'active'),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($isCurrent) {
                $this->syncSetting($session->id, $actor);
            }

            $this->auditLogger->log(
                event: 'academic_session.created',
                actor: $actor,
                auditable: $session,
                newValues: $session->toArray(),
            );

            return $session;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AcademicSession $session, array $data, User $actor): AcademicSession
    {
        return DB::transaction(function () use ($session, $data, $actor) {
            $oldValues = $session->toArray();

            $session->update([
                'name' => $data['name'] ?? $session->name,
                'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $session->name_bn,
                'start_date' => $data['start_date'] ?? $session->start_date,
                'end_date' => $data['end_date'] ?? $session->end_date,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $session->notes,
            ]);

            $this->auditLogger->log(
                event: 'academic_session.updated',
                actor: $actor,
                auditable: $session,
                oldValues: $oldValues,
                newValues: $session->fresh()?->toArray(),
            );

            return $session->fresh();
        });
    }

    public function activateAsCurrent(AcademicSession $session, User $actor, ?string $reason = null): AcademicSession
    {
        if ($session->status === 'archived') {
            throw new DomainException(__('Archived sessions cannot be set as current.'), 'ARCHIVED_SESSION', 422);
        }

        return DB::transaction(function () use ($session, $actor, $reason) {
            $previous = AcademicSession::query()->where('is_current', true)->first();

            AcademicSession::query()->where('id', '!=', $session->id)->update(['is_current' => false]);

            $session->update([
                'is_current' => true,
                'status' => 'active',
                'closed_at' => null,
                'closed_by' => null,
            ]);

            $this->syncSetting($session->id, $actor);

            $this->auditLogger->log(
                event: 'academic_session.activated',
                actor: $actor,
                auditable: $session,
                oldValues: ['previous_current_session_id' => $previous?->id],
                newValues: ['current_session_id' => $session->id],
                reason: $reason,
            );

            return $session->fresh();
        });
    }

    public function closeSession(AcademicSession $session, User $actor, string $reason): AcademicSession
    {
        if ($session->is_current) {
            throw new DomainException(__('Activate another session before closing the current session.'), 'CANNOT_CLOSE_CURRENT_SESSION', 422);
        }

        if ($session->status === 'closed') {
            throw new DomainException(__('Session is already closed.'), 'ALREADY_CLOSED', 422);
        }

        return DB::transaction(function () use ($session, $actor, $reason) {
            $oldStatus = $session->status;

            $session->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                event: 'academic_session.closed',
                actor: $actor,
                auditable: $session,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'closed'],
                reason: $reason,
            );

            return $session->fresh();
        });
    }

    private function syncSetting(int $sessionId, User $actor): void
    {
        SchoolSetting::query()->updateOrCreate(
            ['key' => 'academic.current_session_id'],
            [
                'group' => 'academic',
                'value' => (string) $sessionId,
                'type' => 'integer',
                'is_public' => true,
                'updated_by' => $actor->id,
            ],
        );
    }
}
