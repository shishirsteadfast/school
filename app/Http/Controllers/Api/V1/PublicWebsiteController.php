<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Models\AcademicEvent;
use App\Models\AcademicSession;
use App\Models\ClassRoutine;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\DownloadItem;
use App\Models\GalleryAlbum;
use App\Models\Notice;
use App\Models\RoutinePeriod;
use App\Models\SchoolClass;
use App\Models\SchoolDay;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PublicWebsiteController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SchoolSettingsService $settings,
        private readonly PdfService $pdfService,
    ) {}

    public function home(): JsonResponse
    {
        $currentSession = AcademicSession::query()->where('is_current', true)->first(['id', 'name', 'name_bn']);

        $notices = Notice::query()
            ->where('is_published', true)
            ->whereIn('audience', ['all', 'public'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get(['id', 'title', 'title_bn', 'body', 'body_bn', 'category', 'attachment_path', 'is_featured', 'published_at']);

        $events = AcademicEvent::query()
            ->where('is_published', true)
            ->orderBy('start_date')
            ->limit(6)
            ->get(['id', 'title', 'title_bn', 'event_type', 'start_date', 'end_date', 'description', 'description_bn']);

        $pages = CmsPage::query()
            ->where('is_published', true)
            ->whereIn('slug', ['about', 'principal-message', 'history-mission'])
            ->get(['slug', 'title', 'title_bn', 'body', 'body_bn'])
            ->keyBy('slug');

        return $this->success([
            'settings' => $this->settings->getPublicSettings(),
            'current_session' => $currentSession,
            'highlights' => [
                'active_students' => Student::query()->where('status', 'active')->count(),
                'active_teachers' => TeacherProfile::query()->where('is_active', true)->count(),
                'active_classes' => SchoolClass::query()->where('is_active', true)->count(),
            ],
            'featured_notices' => $notices,
            'upcoming_events' => $events,
            'pages' => $pages,
        ]);
    }

    public function page(string $slug): JsonResponse
    {
        $page = CmsPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail(['id', 'slug', 'title', 'title_bn', 'body', 'body_bn', 'updated_at']);

        return $this->success($page);
    }

    public function teachers(): JsonResponse
    {
        $profiles = TeacherProfile::query()
            ->with(['user:id,name,name_bn'])
            ->where('is_active', true)
            ->where('show_on_public_directory', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $userIds = $profiles->pluck('user_id')->all();
        $assignmentsByUser = TeacherAssignment::query()
            ->with(['subject:id,name,name_bn', 'schoolClass:id,name,name_bn'])
            ->whereIn('teacher_id', $userIds)
            ->where('is_active', true)
            ->get()
            ->groupBy('teacher_id');

        $directory = $profiles->map(function (TeacherProfile $profile) use ($assignmentsByUser): array {
            $subjects = ($assignmentsByUser->get($profile->user_id) ?? collect())
                ->map(fn (TeacherAssignment $a) => [
                    'subject' => $a->subject?->name,
                    'subject_bn' => $a->subject?->name_bn,
                    'class' => $a->schoolClass?->name,
                    'class_bn' => $a->schoolClass?->name_bn,
                ])
                ->unique(fn (array $item) => ($item['class'] ?? '').'|'.($item['subject'] ?? ''))
                ->values();

            // Privacy-safe public representation: zero phone, email, or account secrets.
            return [
                'id' => $profile->id,
                'employee_code' => $profile->employee_code,
                'name' => $profile->user?->name,
                'name_bn' => $profile->user?->name_bn,
                'designation' => $profile->designation,
                'designation_bn' => $profile->designation_bn,
                'qualification' => $profile->qualification,
                'specialization' => $profile->specialization,
                'bio' => $profile->bio,
                'bio_bn' => $profile->bio_bn,
                'photo_url' => $profile->photo_path ? Storage::disk('public')->url($profile->photo_path) : null,
                'assignments' => $subjects,
            ];
        })->values();

        return $this->success($directory);
    }

    public function academics(): JsonResponse
    {
        $currentSessionId = AcademicSession::query()->where('is_current', true)->value('id');

        $classes = SchoolClass::query()
            ->with([
                'sections' => fn ($q) => $q->where('is_active', true)->orderBy('name')->select('id', 'school_class_id', 'name', 'name_bn'),
                'classSubjects' => fn ($q) => $q->where('is_active', true)
                    ->when($currentSessionId, fn ($sq) => $sq->where('academic_session_id', $currentSessionId))
                    ->with('subject:id,name,name_bn,code')
                    ->orderBy('id'),
            ])
            ->where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'code', 'name', 'name_bn', 'level_category', 'capacity']);

        return $this->success($classes);
    }

    public function routines(Request $request): JsonResponse
    {
        $routines = ClassRoutine::query()
            ->with(['academicSession:id,name,name_bn', 'schoolClass:id,name,name_bn', 'section:id,name,name_bn', 'entries.day', 'entries.period', 'entries.subject:id,name,name_bn,code', 'entries.teacher:id,name,name_bn'])
            ->where('is_published', true)
            ->where('is_active', true)
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->orderByDesc('id')
            ->get();

        return $this->success([
            'days' => SchoolDay::query()->where('is_working_day', true)->orderBy('sort_order')->get(),
            'periods' => RoutinePeriod::query()->where('is_active', true)->orderBy('period_number')->get(),
            'routines' => $routines,
        ]);
    }

    public function routinePdf(ClassRoutine $classRoutine): Response
    {
        abort_unless($classRoutine->is_published && $classRoutine->is_active, 404);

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

    public function notices(Request $request): JsonResponse
    {
        $notices = Notice::query()
            ->where('is_published', true)
            ->whereIn('audience', ['all', 'public'])
            ->when($request->query('category'), fn ($q, $cat) => $q->where('category', (string) $cat))
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        $notices->getCollection()->transform(fn (Notice $n) => $this->transformNotice($n));

        return $this->success($notices);
    }

    public function noticeShow(Notice $notice): JsonResponse
    {
        abort_unless($notice->is_published && in_array($notice->audience, ['all', 'public'], true), 404);

        return $this->success($this->transformNotice($notice));
    }

    public function gallery(): JsonResponse
    {
        $albums = GalleryAlbum::query()
            ->with('images')
            ->where('is_published', true)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (GalleryAlbum $album) => [
                'id' => $album->id,
                'title' => $album->title,
                'title_bn' => $album->title_bn,
                'description' => $album->description,
                'description_bn' => $album->description_bn,
                'event_date' => $album->event_date?->toDateString(),
                'images' => $album->images->map(fn ($img) => [
                    'id' => $img->id,
                    'caption' => $img->caption,
                    'caption_bn' => $img->caption_bn,
                    'image_url' => Storage::disk('public')->url($img->image_path),
                ]),
            ]);

        return $this->success($albums);
    }

    public function downloads(): JsonResponse
    {
        $items = DownloadItem::query()
            ->where('is_published', true)
            ->orderByDesc('id')
            ->get()
            ->map(fn (DownloadItem $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'title_bn' => $item->title_bn,
                'category' => $item->category,
                'description' => $item->description,
                'file_url' => Storage::disk('public')->url($item->file_path),
                'file_size' => $item->file_size,
                'created_at' => $item->created_at?->toDateTimeString(),
            ]);

        return $this->success($items);
    }

    public function events(Request $request): JsonResponse
    {
        $events = AcademicEvent::query()
            ->where('is_published', true)
            ->when($request->query('event_type'), fn ($q, $type) => $q->where('event_type', (string) $type))
            ->orderBy('start_date')
            ->paginate(20);

        return $this->success($events);
    }

    public function contact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $msg = ContactMessage::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => isset($validated['email']) ? trim((string) $validated['email']) : null,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        return $this->success(['id' => $msg->id], __('Thank you for contacting us. We will respond soon.'), 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformNotice(Notice $notice): array
    {
        return [
            'id' => $notice->id,
            'title' => $notice->title,
            'title_bn' => $notice->title_bn,
            'body' => $notice->body,
            'body_bn' => $notice->body_bn,
            'category' => $notice->category,
            'audience' => $notice->audience,
            'is_featured' => $notice->is_featured,
            'published_at' => $notice->published_at?->toDateTimeString(),
            'attachment_url' => $notice->attachment_path ? Storage::disk('public')->url($notice->attachment_path) : null,
        ];
    }
}
