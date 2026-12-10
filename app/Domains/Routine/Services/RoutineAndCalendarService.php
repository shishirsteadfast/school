<?php

namespace App\Domains\Routine\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\AcademicEvent;
use App\Models\ClassRoutine;
use App\Models\RoutineEntry;
use App\Models\RoutinePeriod;
use App\Models\SchoolDay;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RoutineAndCalendarService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoutine(array $data, User $actor): ClassRoutine
    {
        return DB::transaction(function () use ($data, $actor) {
            $maxVersion = (int) ClassRoutine::query()
                ->where('academic_session_id', $data['academic_session_id'])
                ->where('school_class_id', $data['school_class_id'])
                ->when(
                    empty($data['section_id']),
                    fn ($q) => $q->whereNull('section_id'),
                    fn ($q) => $q->where('section_id', (int) $data['section_id'])
                )
                ->max('version');

            $routine = ClassRoutine::create([
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $data['school_class_id'],
                'section_id' => $data['section_id'] ?? null,
                'title' => $data['title'],
                'version' => $maxVersion + 1,
                'effective_from' => $data['effective_from'] ?? now()->toDateString(),
                'is_published' => false,
                'is_active' => true,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                event: 'routine.created',
                actor: $actor,
                auditable: $routine,
                newValues: $routine->toArray(),
            );

            return $routine->load(['academicSession', 'schoolClass', 'section']);
        });
    }

    /**
     * Add or replace a slot entry while validating class/section, teacher, and room conflicts (SRS §14).
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertEntry(ClassRoutine $routine, array $data, User $actor): RoutineEntry
    {
        return DB::transaction(function () use ($routine, $data, $actor) {
            $day = SchoolDay::query()->findOrFail($data['school_day_id']);
            if (! $day->is_working_day) {
                throw new DomainException(__('Cannot schedule routine entries on a non-working day.'), 'NON_WORKING_DAY', 422);
            }

            $period = RoutinePeriod::query()->findOrFail($data['routine_period_id']);
            if (! $period->is_active) {
                throw new DomainException(__('Selected period is inactive.'), 'INACTIVE_PERIOD', 422);
            }

            $existingSlot = RoutineEntry::query()
                ->where('class_routine_id', $routine->id)
                ->where('school_day_id', $day->id)
                ->where('routine_period_id', $period->id)
                ->first();

            $teacherId = isset($data['teacher_id']) ? (int) $data['teacher_id'] : null;
            $room = ! empty($data['room_number']) ? trim((string) $data['room_number']) : null;

            if ($teacherId !== null) {
                $teacherConflict = RoutineEntry::query()
                    ->whereHas('routine', function ($q) use ($routine): void {
                        $q->where('academic_session_id', $routine->academic_session_id)
                            ->where('is_active', true);
                    })
                    ->where('school_day_id', $day->id)
                    ->where('routine_period_id', $period->id)
                    ->where('teacher_id', $teacherId)
                    ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
                    ->exists();

                if ($teacherConflict) {
                    throw new DomainException(
                        __('Teacher schedule conflict: selected teacher is already assigned in another class for this day and period.'),
                        'TEACHER_ROUTINE_CONFLICT',
                        422
                    );
                }
            }

            if ($room !== null) {
                $roomConflict = RoutineEntry::query()
                    ->whereHas('routine', function ($q) use ($routine): void {
                        $q->where('academic_session_id', $routine->academic_session_id)
                            ->where('is_active', true);
                    })
                    ->where('school_day_id', $day->id)
                    ->where('routine_period_id', $period->id)
                    ->where('room_number', $room)
                    ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
                    ->exists();

                if ($roomConflict) {
                    throw new DomainException(
                        __('Room conflict: room :room is already booked for this day and period.', ['room' => $room]),
                        'ROOM_ROUTINE_CONFLICT',
                        422
                    );
                }
            }

            $entry = RoutineEntry::query()->updateOrCreate(
                [
                    'class_routine_id' => $routine->id,
                    'school_day_id' => $day->id,
                    'routine_period_id' => $period->id,
                ],
                [
                    'subject_id' => $data['subject_id'] ?? null,
                    'teacher_id' => $teacherId,
                    'room_number' => $room,
                ]
            );

            $this->auditLogger->log(
                event: 'routine.entry_saved',
                actor: $actor,
                auditable: $routine,
                newValues: $entry->toArray(),
            );

            return $entry->load(['day', 'period', 'subject', 'teacher']);
        });
    }

    public function setPublished(ClassRoutine $routine, bool $isPublished, User $actor): ClassRoutine
    {
        if ($isPublished) {
            // Deactivate/unpublish older published routines for same class/section/session while preserving history
            ClassRoutine::query()
                ->where('id', '!=', $routine->id)
                ->where('academic_session_id', $routine->academic_session_id)
                ->where('school_class_id', $routine->school_class_id)
                ->when(
                    $routine->section_id === null,
                    fn ($q) => $q->whereNull('section_id'),
                    fn ($q) => $q->where('section_id', $routine->section_id)
                )
                ->where('is_published', true)
                ->update(['is_published' => false]);
        }

        $routine->update([
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'published_by' => $isPublished ? $actor->id : null,
        ]);

        $this->auditLogger->log(
            event: $isPublished ? 'routine.published' : 'routine.unpublished',
            actor: $actor,
            auditable: $routine,
        );

        return $routine->fresh(['entries.day', 'entries.period', 'entries.subject', 'entries.teacher']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEvent(array $data, User $actor): AcademicEvent
    {
        $event = AcademicEvent::create([
            'academic_session_id' => $data['academic_session_id'] ?? null,
            'title' => $data['title'],
            'title_bn' => $data['title_bn'] ?? null,
            'event_type' => $data['event_type'] ?? 'event',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? $data['start_date'],
            'description' => $data['description'] ?? null,
            'description_bn' => $data['description_bn'] ?? null,
            'audience' => $data['audience'] ?? 'public',
            'is_published' => (bool) ($data['is_published'] ?? true),
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'academic_event.created',
            actor: $actor,
            auditable: $event,
            newValues: $event->toArray(),
        );

        return $event;
    }
}
