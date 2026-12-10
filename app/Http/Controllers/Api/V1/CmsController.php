<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\DownloadItem;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\Notice;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CmsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function notices(): JsonResponse
    {
        $notices = Notice::query()->orderByDesc('id')->paginate(25);
        $notices->getCollection()->transform(function (Notice $n): Notice {
            $n->setAttribute('attachment_url', $n->attachment_path ? Storage::disk('public')->url($n->attachment_path) : null);

            return $n;
        });

        return $this->success($notices);
    }

    public function storeNotice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'body_bn' => ['nullable', 'string', 'max:10000'],
            'category' => ['sometimes', 'string', 'max:40'],
            'audience' => ['sometimes', Rule::in(['all', 'public', 'students', 'teachers', 'guardians'])],
            'is_featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('cms/notices', 'public')
            : null;

        $isPublished = filter_var($validated['is_published'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $notice = Notice::create([
            'title' => $validated['title'],
            'title_bn' => $validated['title_bn'] ?? null,
            'body' => $validated['body'],
            'body_bn' => $validated['body_bn'] ?? null,
            'category' => $validated['category'] ?? 'general',
            'audience' => $validated['audience'] ?? 'all',
            'attachment_path' => $path,
            'is_featured' => filter_var($validated['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        $this->auditLogger->log('cms.notice_created', $request->user(), $notice, newValues: ['title' => $notice->title]);

        return $this->success($notice, __('Notice created successfully.'), 201);
    }

    public function updateNotice(Request $request, Notice $notice): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:10000'],
            'body_bn' => ['nullable', 'string', 'max:10000'],
            'category' => ['sometimes', 'string', 'max:40'],
            'audience' => ['sometimes', Rule::in(['all', 'public', 'students', 'teachers', 'guardians'])],
            'is_featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_published', $validated) && $validated['is_published'] && ! $notice->published_at) {
            $validated['published_at'] = now();
        }

        $notice->update($validated);
        $this->auditLogger->log('cms.notice_updated', $request->user(), $notice, newValues: $validated);

        return $this->success($notice->fresh(), __('Notice updated.'));
    }

    public function albums(): JsonResponse
    {
        $albums = GalleryAlbum::query()->with('images')->orderByDesc('id')->get();
        $albums->each(function (GalleryAlbum $album): void {
            $album->images->each(function (GalleryImage $img): void {
                $img->setAttribute('image_url', Storage::disk('public')->url($img->image_path));
            });
        });

        return $this->success($albums);
    }

    public function storeAlbum(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_bn' => ['nullable', 'string', 'max:2000'],
            'event_date' => ['nullable', 'date'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $album = GalleryAlbum::create([
            ...$validated,
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'created_by' => $request->user()->id,
        ]);

        $this->auditLogger->log('cms.album_created', $request->user(), $album);

        return $this->success($album->load('images'), __('Gallery album created.'), 201);
    }

    public function uploadGalleryImages(Request $request, GalleryAlbum $album): JsonResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'caption_bn' => ['nullable', 'string', 'max:255'],
        ]);

        $created = [];
        $order = ((int) $album->images()->max('sort_order')) + 1;

        foreach ($request->file('images', []) as $file) {
            $path = $file->store("cms/gallery/{$album->id}", 'public');
            $created[] = GalleryImage::create([
                'gallery_album_id' => $album->id,
                'caption' => $validated['caption'] ?? null,
                'caption_bn' => $validated['caption_bn'] ?? null,
                'image_path' => $path,
                'sort_order' => $order++,
            ]);
        }

        return $this->success($created, __('Gallery images uploaded.'), 201);
    }

    public function downloads(): JsonResponse
    {
        $items = DownloadItem::query()->orderByDesc('id')->get();
        $items->each(fn (DownloadItem $item) => $item->setAttribute('file_url', Storage::disk('public')->url($item->file_path)));

        return $this->success($items);
    }

    public function storeDownload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['sometimes', 'boolean'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store('cms/downloads', 'public');

        $item = DownloadItem::create([
            'title' => $validated['title'],
            'title_bn' => $validated['title_bn'] ?? null,
            'category' => $validated['category'] ?? 'form',
            'description' => $validated['description'] ?? null,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'is_published' => filter_var($validated['is_published'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'uploaded_by' => $request->user()->id,
        ]);

        $this->auditLogger->log('cms.download_uploaded', $request->user(), $item);

        return $this->success($item, __('Download item published.'), 201);
    }

    public function pages(): JsonResponse
    {
        return $this->success(CmsPage::query()->orderBy('slug')->get());
    }

    public function upsertPage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:50000'],
            'body_bn' => ['nullable', 'string', 'max:50000'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $page = CmsPage::query()->updateOrCreate(
            ['slug' => $validated['slug']],
            [
                'title' => $validated['title'],
                'title_bn' => $validated['title_bn'] ?? null,
                'body' => $validated['body'],
                'body_bn' => $validated['body_bn'] ?? null,
                'is_published' => (bool) ($validated['is_published'] ?? true),
                'updated_by' => $request->user()->id,
            ]
        );

        $this->auditLogger->log('cms.page_saved', $request->user(), $page, newValues: ['slug' => $page->slug]);

        return $this->success($page, __('Page saved successfully.'));
    }

    public function contactMessages(): JsonResponse
    {
        return $this->success(ContactMessage::query()->orderByDesc('id')->paginate(25));
    }

    public function updateContactStatus(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['new', 'reviewed', 'archived'])],
        ]);

        $contactMessage->update(['status' => $validated['status']]);

        return $this->success($contactMessage->fresh(), __('Message status updated.'));
    }
}
