<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Routine\Services\RoutineAndCalendarService;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Models\AcademicEvent;
use App\Models\ClassRoutine;
use App\Models\RoutinePeriod;
use App\Models\SchoolDay;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RoutineAndCalendarController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RoutineAndCalendarService $service,
        private readonly PdfService $pdfService,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function days(): JsonResponse
    {
        return $this->success(SchoolDay::query()->orderBy('sort_order')->get());
    }

    public function updateDay(Request $request, SchoolDay $schoolDay): JsonResponse
    {
        $validated = $request->validate([
            'is_working_day' => ['required', 'boolean'],
        ]);

        $schoolDay->update(['is_working_day' => (bool) $validated['is_working_day']]);

        return $this->success($schoolDay->fresh(), __('School day updated.'));
    }

    public function periods(): JsonResponse
    {
        return $this->success(RoutinePeriod::query()->orderBy('period_number')->get());
    }

    public function storePeriod(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'name_bn' => ['nullable', 'string', 'max:64'],
            'period_number' => ['required', 'integer', 'min:1'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_break' => ['sometimes', 'boolean'],
        ]);

        $period = RoutinePeriod::create($validated);

        return $this->success($period, __('Routine period created.'), 201);
    }

    public function routines(Request $request): JsonResponse
    {
        $routines = ClassRoutine::query()
            ->with(['academicSession', 'schoolClass', 'section', 'entries.day', 'entries.period', 'entries.subject', 'entries.teacher'])
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->query('section_id'), fn ($q, $id) => $q->where('section_id', (int) $id))
            ->when($request->boolean('published_only'), fn ($q) => $q->where('is_published', true))
            ->orderByDesc('id')
            ->get();

        return $this->success($routines);
    }

    public function storeRoutine(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'title' => ['required', 'string', 'max:150'],
            'effective_from' => ['nullable', 'date'],
        ]);

        return $this->success($this->service->createRoutine($validated, $request->user()), __('Routine created.'), 201);
    }

    public function upsertEntry(Request $request, ClassRoutine $classRoutine): JsonResponse
    {
        $validated = $request->validate([
            'school_day_id' => ['required', 'integer', 'exists:school_days,id'],
            'routine_period_id' => ['required', 'integer', 'exists:routine_periods,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'room_number' => ['nullable', 'string', 'max:50'],
        ]);

        $entry = $this->service->upsertEntry($classRoutine, $validated, $request->user());

        return $this->success($entry, __('Routine slot saved.'));
    }

    public function publishRoutine(Request $request, ClassRoutine $classRoutine): JsonResponse
    {
        $validated = $request->validate([
            'is_published' => ['required', 'boolean'],
        ]);

        return $this->success(
            $this->service->setPublished($classRoutine, (bool) $validated['is_published'], $request->user()),
            __('Routine publication status updated.')
        );
    }

    public function teacherRoutine(Request $request): JsonResponse
    {
        $teacherId = (int) ($request->query('teacher_id') ?: $request->user()->id);

        $routines = ClassRoutine::query()
            ->with(['schoolClass', 'section', 'entries' => function ($q) use ($teacherId): void {
                $q->where('teacher_id', $teacherId)->with(['day', 'period', 'subject']);
            }])
            ->where('is_published', true)
            ->where('is_active', true)
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->whereHas('entries', fn ($q) => $q->where('teacher_id', $teacherId))
            ->get();

        return $this->success($routines);
    }

    public function routinePdf(ClassRoutine $classRoutine): Response
    {
        $classRoutine->load(['academicSession', 'schoolClass', 'section', 'entries.day', 'entries.period', 'entries.subject', 'entries.teacher']);
        $days = SchoolDay::query()->where('is_working_day', true)->orderBy('sort_order')->get();
        $periods = RoutinePeriod::query()->where('is_active', true)->orderBy('period_number')->get();

        $binary = $this->pdfService->renderView('pdf.routine', [
            'routine' => $classRoutine,
            'days' => $days,
            'periods' => $periods,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
        ], ['orientation' => 'L']);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"routine-{$classRoutine->id}.pdf\"",
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        $events = AcademicEvent::query()
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('event_type'), fn ($q, $type) => $q->where('event_type', (string) $type))
            ->when($request->boolean('published_only'), fn ($q) => $q->where('is_published', true))
            ->orderBy('start_date')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return $this->success($events);
    }

    public function storeEvent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'event_type' => ['required', 'string', 'max:32'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_bn' => ['nullable', 'string', 'max:2000'],
            'audience' => ['nullable', 'string', 'max:32'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        return $this->success($this->service->createEvent($validated, $request->user()), __('Academic event created.'), 201);
    }
}
