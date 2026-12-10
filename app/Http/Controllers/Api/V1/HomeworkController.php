<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HomeworkCompletion;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HomeworkController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('homework.manage')) {
            // Scoped Student or Verified Guardian view only
            $student = $this->resolveViewerStudent($request);
            $activeEnrollment = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->latest('id')
                ->first();

            if (! $activeEnrollment) {
                return $this->success([]);
            }

            $list = Homework::query()
                ->with([
                    'schoolClass:id,name,name_bn',
                    'section:id,name,name_bn',
                    'subject:id,name,name_bn',
                    'teacher:id,name,name_bn',
                    'completions' => fn ($q) => $q->where('student_id', $student->id),
                ])
                ->where('is_published', true)
                ->where('academic_session_id', $activeEnrollment->academic_session_id)
                ->where('school_class_id', $activeEnrollment->school_class_id)
                ->where(function ($q) use ($activeEnrollment): void {
                    $q->whereNull('section_id')->orWhere('section_id', $activeEnrollment->section_id);
                })
                ->orderByDesc('due_date')
                ->paginate(20);

            $list->getCollection()->transform(function (Homework $hw): Homework {
                $hw->setAttribute('attachment_url', $hw->attachment_path ? Storage::disk('public')->url($hw->attachment_path) : null);

                return $hw;
            });

            return $this->success($list);
        }

        $query = Homework::query()
            ->with(['schoolClass:id,name,name_bn', 'section:id,name,name_bn', 'subject:id,name,name_bn', 'teacher:id,name,name_bn'])
            ->withCount('completions')
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->query('subject_id'), fn ($q, $id) => $q->where('subject_id', (int) $id))
            ->orderByDesc('assigned_date')
            ->orderByDesc('id');

        if (! $user->can('students.update') && ! $user->hasRole('Super Admin')) {
            $assignedClassIds = TeacherAssignment::query()
                ->where('teacher_id', $user->id)
                ->where('is_active', true)
                ->pluck('school_class_id');
            $query->whereIn('school_class_id', $assignedClassIds);
        }

        $list = $query->paginate(20);
        $list->getCollection()->transform(function (Homework $hw): Homework {
            $hw->setAttribute('attachment_url', $hw->attachment_path ? Storage::disk('public')->url($hw->attachment_path) : null);

            return $hw;
        });

        return $this->success($list);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:200'],
            'title_bn' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'assigned_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:assigned_date'],
            'is_published' => ['sometimes', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (! $user->can('students.update') && ! $user->hasRole('Super Admin')) {
            $assigned = TeacherAssignment::query()
                ->where('teacher_id', $user->id)
                ->where('school_class_id', (int) $validated['school_class_id'])
                ->where('subject_id', (int) $validated['subject_id'])
                ->where('is_active', true)
                ->exists();
            abort_unless($assigned, 403, __('You are only authorized to assign homework to your assigned class and subject.'));
        }

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('homework', 'public')
            : null;

        $hw = Homework::create([
            'academic_session_id' => $validated['academic_session_id'],
            'school_class_id' => $validated['school_class_id'],
            'section_id' => $validated['section_id'] ?? null,
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $user->id,
            'title' => $validated['title'],
            'title_bn' => $validated['title_bn'] ?? null,
            'description' => $validated['description'],
            'attachment_path' => $path,
            'assigned_date' => $validated['assigned_date'],
            'due_date' => $validated['due_date'],
            'is_published' => filter_var($validated['is_published'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);

        $this->auditLogger->log('homework.created', $user, $hw, newValues: ['title' => $hw->title]);

        return $this->success($hw->load(['schoolClass', 'subject']), __('Homework created successfully.'), 201);
    }

    public function completions(Homework $homework): JsonResponse
    {
        return $this->success(
            $homework->completions()->with('student:id,student_id_code,name,name_bn')->get()
        );
    }

    public function markCompletions(Request $request, Homework $homework): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('students.update') && ! $user->hasRole('Super Admin')) {
            $assigned = TeacherAssignment::query()
                ->where('teacher_id', $user->id)
                ->where('school_class_id', $homework->school_class_id)
                ->where('subject_id', $homework->subject_id)
                ->where('is_active', true)
                ->exists();
            abort_unless($assigned || $homework->teacher_id === $user->id, 403);
        }

        $validated = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.status' => ['required', Rule::in(['pending', 'completed', 'incomplete'])],
            'entries.*.teacher_feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $saved = [];
        foreach ($validated['entries'] as $entry) {
            $saved[] = HomeworkCompletion::query()->updateOrCreate(
                [
                    'homework_id' => $homework->id,
                    'student_id' => (int) $entry['student_id'],
                ],
                [
                    'status' => $entry['status'],
                    'teacher_feedback' => $entry['teacher_feedback'] ?? null,
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                ]
            );
        }

        return $this->success($saved, __('Homework completion tracking updated.'));
    }

    private function resolveViewerStudent(Request $request): Student
    {
        $user = $request->user();
        $selfStudent = Student::query()->where('user_id', $user->id)->first();
        if ($selfStudent) {
            if ($request->query('student_id') && (int) $request->query('student_id') !== $selfStudent->id) {
                abort(403);
            }

            return $selfStudent;
        }

        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        abort_unless($guardian !== null, 403);

        $requestedStudentId = $request->query('student_id') ? (int) $request->query('student_id') : null;
        $verifiedQuery = $guardian->students()->wherePivot('is_verified', true);

        if ($requestedStudentId) {
            $child = $verifiedQuery->where('students.id', $requestedStudentId)->first();
            abort_unless($child !== null, 403);

            return $child;
        }

        $firstChild = $verifiedQuery->first();
        abort_unless($firstChild !== null, 403);

        return $firstChild;
    }
}
