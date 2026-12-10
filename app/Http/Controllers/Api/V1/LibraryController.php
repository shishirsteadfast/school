<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Audit\Services\AuditLogger;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function books(Request $request): JsonResponse
    {
        $books = Book::query()
            ->when($request->query('search'), function ($q, $s): void {
                $term = '%'.trim((string) $s).'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)
                    ->orWhere('title_bn', 'like', $term)
                    ->orWhere('author', 'like', $term)
                    ->orWhere('isbn_or_code', 'like', $term));
            })
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', (string) $c))
            ->orderBy('title')
            ->paginate(25);

        return $this->success($books);
    }

    public function storeBook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_bn' => ['nullable', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'isbn_or_code' => ['required', 'string', 'max:64', 'unique:books,isbn_or_code'],
            'category' => ['sometimes', 'string', 'max:80'],
            'shelf_location' => ['nullable', 'string', 'max:64'],
            'total_copies' => ['required', 'integer', 'min:1'],
        ]);

        $book = Book::create([
            ...$validated,
            'category' => $validated['category'] ?? 'General',
            'available_copies' => (int) $validated['total_copies'],
            'is_active' => true,
        ]);

        $this->auditLogger->log('library.book_added', $request->user(), $book, newValues: ['title' => $book->title]);

        return $this->success($book, __('Book added to catalog.'), 201);
    }

    public function issues(Request $request): JsonResponse
    {
        $issues = BookIssue::query()
            ->with([
                'book:id,title,title_bn,isbn_or_code',
                'student:id,student_id_code,name,name_bn',
                'user:id,name,name_bn,phone',
            ])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', (string) $s))
            ->orderByDesc('id')
            ->paginate(25);

        return $this->success($issues);
    }

    public function issueBook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'borrower_type' => ['required', Rule::in(['student', 'staff'])],
            'borrower_student_id' => ['required_if:borrower_type,student', 'nullable', 'integer', 'exists:students,id'],
            'borrower_user_id' => ['required_if:borrower_type,staff', 'nullable', 'integer', 'exists:users,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $issue = DB::transaction(function () use ($validated, $request): BookIssue {
            /** @var Book $book */
            $book = Book::query()->whereKey($validated['book_id'])->lockForUpdate()->firstOrFail();

            if (! $book->is_active || $book->available_copies < 1) {
                throw new DomainException(__('No available copies remain for this book.'), 'BOOK_OUT_OF_STOCK', 422);
            }

            $book->decrement('available_copies');

            $created = BookIssue::create([
                'book_id' => $book->id,
                'borrower_type' => $validated['borrower_type'],
                'borrower_student_id' => $validated['borrower_type'] === 'student' ? $validated['borrower_student_id'] : null,
                'borrower_user_id' => $validated['borrower_type'] === 'staff' ? $validated['borrower_user_id'] : null,
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'status' => 'issued',
                'remarks' => $validated['remarks'] ?? null,
                'issued_by' => $request->user()->id,
            ]);

            $this->auditLogger->log('library.book_issued', $request->user(), $created, newValues: ['book_id' => $book->id]);

            return $created->load(['book', 'student:id,student_id_code,name', 'user:id,name']);
        });

        return $this->success($issue, __('Book issued successfully.'), 201);
    }

    public function returnBook(Request $request, BookIssue $bookIssue): JsonResponse
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = DB::transaction(function () use ($bookIssue, $validated, $request): BookIssue {
            /** @var BookIssue $locked */
            $locked = BookIssue::query()->whereKey($bookIssue->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'returned') {
                throw new DomainException(__('This book issue is already marked as returned.'), 'ALREADY_RETURNED', 422);
            }

            /** @var Book $book */
            $book = Book::query()->whereKey($locked->book_id)->lockForUpdate()->firstOrFail();
            if ($book->available_copies < $book->total_copies) {
                $book->increment('available_copies');
            }

            $fine = $validated['fine_amount'] ?? null;
            if ($fine === null) {
                $dailyFine = (float) $this->settings->get('library.daily_fine_bdt', 0);
                $returnCarbon = Carbon::parse($validated['return_date']);
                $dueCarbon = Carbon::parse($locked->due_date);
                $overdueDays = $returnCarbon->gt($dueCarbon) ? $dueCarbon->diffInDays($returnCarbon) : 0;
                $fine = $overdueDays * $dailyFine;
            }

            $locked->update([
                'return_date' => $validated['return_date'],
                'fine_amount' => number_format((float) $fine, 2, '.', ''),
                'status' => 'returned',
                'remarks' => $validated['remarks'] ?? $locked->remarks,
                'returned_by' => $request->user()->id,
            ]);

            $this->auditLogger->log('library.book_returned', $request->user(), $locked, newValues: ['fine_amount' => $locked->fine_amount]);

            return $locked->fresh(['book', 'student:id,student_id_code,name', 'user:id,name']);
        });

        return $this->success($updated, __('Book returned successfully.'));
    }
}
