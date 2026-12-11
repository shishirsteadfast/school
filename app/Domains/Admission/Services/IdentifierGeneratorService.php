<?php

namespace App\Domains\Admission\Services;

use App\Domains\Settings\Services\SchoolSettingsService;
use App\Models\AcademicSession;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;

class IdentifierGeneratorService
{
    public function __construct(
        private readonly SchoolSettingsService $settings,
    ) {}

    public function nextSequence(string $scopeKey): int
    {
        return DB::transaction(function () use ($scopeKey): int {
            DB::table('identifier_sequences')->insertOrIgnore([
                'scope_key' => $scopeKey,
                'last_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('identifier_sequences')
                ->where('scope_key', $scopeKey)
                ->lockForUpdate()
                ->first();

            $next = ((int) $row->last_value) + 1;

            DB::table('identifier_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_value' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });
    }

    public function generateStudentId(AcademicSession $session): string
    {
        $prefix = (string) $this->settings->get('identifiers.student_id_prefix', 'BMS');
        $digits = max(2, (int) $this->settings->get('identifiers.student_id_digits', 4));
        $format = (string) $this->settings->get('identifiers.student_id_format', '{PREFIX}-{YEAR}-{SEQ}');
        $year = $this->extractYear($session);

        $seq = $this->nextSequence("student_id:{$year}");
        $padded = str_pad((string) $seq, $digits, '0', STR_PAD_LEFT);

        return strtr($format, [
            '{PREFIX}' => $prefix,
            '{YEAR}' => $year,
            '{SEQ}' => $padded,
        ]);
    }

    public function generateAdmissionRoll(AcademicSession $session): string
    {
        $format = (string) $this->settings->get('identifiers.admission_roll_format', 'ADM-{YEAR}-{SEQ}');
        $digits = max(2, (int) $this->settings->get('identifiers.student_id_digits', 4));
        $year = $this->extractYear($session);

        $seq = $this->nextSequence("admission_roll:{$session->id}");
        $padded = str_pad((string) $seq, $digits, '0', STR_PAD_LEFT);

        return strtr($format, [
            '{YEAR}' => $year,
            '{SEQ}' => $padded,
        ]);
    }

    public function generateApplicationNo(AcademicSession $session): string
    {
        $year = $this->extractYear($session);
        $seq = $this->nextSequence("application_no:{$session->id}");

        return sprintf('APP-%s-%04d', $year, $seq);
    }

    public function generateFormNumber(AcademicSession $session): string
    {
        $year = $this->extractYear($session);
        $seq = $this->nextSequence("form_number:{$session->id}");

        return sprintf('FRM-%s-%04d', $year, $seq);
    }

    public function generateInvoiceNumber(AcademicSession $session): string
    {
        $prefix = (string) $this->settings->get('finance.invoice_prefix', 'INV');
        $year = $this->extractYear($session);
        $seq = $this->nextSequence("invoice:{$year}");

        return sprintf('%s-%s-%05d', $prefix, $year, $seq);
    }

    public function generateReceiptNumber(): string
    {
        $prefix = (string) $this->settings->get('finance.receipt_prefix', 'RCP');
        $year = now()->format('Y');
        $seq = $this->nextSequence("receipt:{$year}");

        return sprintf('%s-%s-%05d', $prefix, $year, $seq);
    }

    public function generatePaymentReference(): string
    {
        $year = now()->format('Y');
        $seq = $this->nextSequence("payment:{$year}");

        return sprintf('PAY-%s-%06d', $year, $seq);
    }

    public function nextClassRoll(int $sessionId, int $classId, ?int $sectionId): int
    {
        return DB::transaction(function () use ($sessionId, $classId, $sectionId): int {
            $max = Enrollment::query()
                ->where('academic_session_id', $sessionId)
                ->where('school_class_id', $classId)
                ->when($sectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $sectionId))
                ->where('status', 'active')
                ->lockForUpdate()
                ->max('class_roll');

            return ((int) $max) + 1;
        });
    }

    private function extractYear(AcademicSession $session): string
    {
        if (preg_match('/\d{4}/', $session->name, $matches)) {
            return $matches[0];
        }

        return $session->start_date?->format('Y') ?? now()->format('Y');
    }
}
