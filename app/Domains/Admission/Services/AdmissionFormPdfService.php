<?php

namespace App\Domains\Admission\Services;

use App\Domains\Settings\Services\SchoolSettingsService;
use App\Models\AdmissionApplication;
use App\Models\Student;
use App\Support\PdfService;
use Illuminate\Support\Facades\Storage;

class AdmissionFormPdfService
{
    public function __construct(
        private readonly PdfService $pdfService,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function renderForStudent(Student $student): string
    {
        $student->loadMissing([
            'activeEnrollment.schoolClass',
            'activeEnrollment.academicSession',
            'enrollments' => fn ($q) => $q->with(['schoolClass', 'academicSession'])->orderByDesc('id'),
        ]);

        $enrollment = $student->activeEnrollment ?? $student->enrollments->first();
        $className = $enrollment?->schoolClass?->name_bn ?: ($enrollment?->schoolClass?->name ?? '');

        $form = [
            'form_number' => $student->form_number ?: ($student->admission_roll ?: $student->student_id_code),
            'student_id_code' => $student->student_id_code,
            'student_name_bn' => $student->name_bn ?: '',
            'student_name' => strtoupper($student->name),
            'birth_registration_no' => $student->birth_registration_no ?: '',
            'class_name' => $className,
            'session_name' => $enrollment?->academicSession?->name_bn ?: ($enrollment?->academicSession?->name ?? ''),
            'father_name_bn' => $student->father_name_bn ?: '',
            'father_name' => strtoupper((string) ($student->father_name ?? '')),
            'father_occupation' => $student->father_occupation ?: '',
            'father_nid' => $student->father_nid ?: '',
            'father_phone' => $student->father_phone ?: '',
            'father_alt_phone' => $student->father_alt_phone ?: '',
            'father_village' => $student->father_village ?: '',
            'father_post_office' => $student->father_post_office ?: '',
            'father_upazila' => $student->father_upazila ?: '',
            'father_district' => $student->father_district ?: '',
            'mother_name_bn' => $student->mother_name_bn ?: '',
            'mother_name' => strtoupper((string) ($student->mother_name ?? '')),
            'mother_occupation' => $student->mother_occupation ?: '',
            'mother_nid' => $student->mother_nid ?: '',
            'mother_phone' => $student->mother_phone ?: '',
            'mother_alt_phone' => $student->mother_alt_phone ?: '',
            'mother_village' => $student->mother_village ?: '',
            'mother_post_office' => $student->mother_post_office ?: '',
            'mother_upazila' => $student->mother_upazila ?: '',
            'mother_district' => $student->mother_district ?: '',
            'previous_school' => $student->previous_school ?: '',
            'date_of_birth' => $student->date_of_birth?->format('d-m-Y') ?? '',
            'previous_result' => $student->previous_result ?: '',
            'tc_number_date' => $student->tc_number_date ?: '',
            'student_signature' => $student->student_signature ?: '',
            'guardian_signature' => $student->guardian_signature ?: '',
            'pledge_student_name' => $student->name_bn ?: $student->name,
            'office_order_class' => $className,
            'fallback_address' => $student->address ?: '',
        ];

        return $this->renderPayload($form, $student->photo_path);
    }

    public function renderForApplication(AdmissionApplication $application): string
    {
        $application->loadMissing(['academicSession', 'requestedClass']);
        $extra = is_array($application->extra_data) ? $application->extra_data : [];
        $className = $application->requestedClass?->name_bn ?: ($application->requestedClass?->name ?? '');

        $tcCombined = $extra['tc_number_date'] ?? '';
        if ($tcCombined === '' && (! empty($extra['tc_number']) || ! empty($extra['tc_date']))) {
            $tcCombined = trim(implode(' / ', array_filter([$extra['tc_number'] ?? null, $extra['tc_date'] ?? null])));
        }

        $form = [
            'form_number' => $application->application_no,
            'student_id_code' => '',
            'student_name_bn' => $application->student_name_bn ?: '',
            'student_name' => strtoupper($application->student_name),
            'birth_registration_no' => (string) ($extra['birth_registration_no'] ?? ''),
            'class_name' => $className,
            'session_name' => $application->academicSession?->name_bn ?: ($application->academicSession?->name ?? ''),
            'father_name_bn' => (string) ($extra['father_name_bn'] ?? ''),
            'father_name' => strtoupper((string) ($extra['father_name'] ?? '')),
            'father_occupation' => (string) ($extra['father_occupation'] ?? ''),
            'father_nid' => (string) ($extra['father_nid'] ?? ''),
            'father_phone' => (string) ($extra['father_phone'] ?? $application->guardian_phone),
            'father_alt_phone' => (string) ($extra['father_alt_phone'] ?? ''),
            'father_village' => (string) ($extra['father_village'] ?? ''),
            'father_post_office' => (string) ($extra['father_post_office'] ?? ''),
            'father_upazila' => (string) ($extra['father_upazila'] ?? ''),
            'father_district' => (string) ($extra['father_district'] ?? ''),
            'mother_name_bn' => (string) ($extra['mother_name_bn'] ?? ''),
            'mother_name' => strtoupper((string) ($extra['mother_name'] ?? '')),
            'mother_occupation' => (string) ($extra['mother_occupation'] ?? ''),
            'mother_nid' => (string) ($extra['mother_nid'] ?? ''),
            'mother_phone' => (string) ($extra['mother_phone'] ?? ''),
            'mother_alt_phone' => (string) ($extra['mother_alt_phone'] ?? ''),
            'mother_village' => (string) ($extra['mother_village'] ?? ''),
            'mother_post_office' => (string) ($extra['mother_post_office'] ?? ''),
            'mother_upazila' => (string) ($extra['mother_upazila'] ?? ''),
            'mother_district' => (string) ($extra['mother_district'] ?? ''),
            'previous_school' => $application->previous_school ?: '',
            'date_of_birth' => $application->date_of_birth?->format('d-m-Y') ?? '',
            'previous_result' => (string) ($extra['previous_result'] ?? ''),
            'tc_number_date' => $tcCombined,
            'student_signature' => (string) ($extra['student_signature'] ?? ''),
            'guardian_signature' => (string) ($extra['guardian_signature'] ?? $application->guardian_name),
            'pledge_student_name' => $application->student_name_bn ?: $application->student_name,
            'office_order_class' => $application->status === 'approved' ? $className : '',
            'fallback_address' => $application->address ?: '',
        ];

        return $this->renderPayload($form, $application->photo_path);
    }

    /**
     * @param  array<string, string>  $form
     */
    private function renderPayload(array $form, ?string $photoPath): string
    {
        $logoFile = $this->resolveLogoPath();
        $logoDataUri = $logoFile
            ? 'data:image/'.(pathinfo($logoFile, PATHINFO_EXTENSION) ?: 'jpeg').';base64,'.base64_encode((string) file_get_contents($logoFile))
            : null;

        $photoDataUri = $this->resolvePhotoDataUri($photoPath);

        $shortAddress = (string) $this->settings->get('school.short_address_bn', 'পান্ডুল, উলিপুর, কুড়িগ্রাম');
        $schoolPhone = (string) $this->settings->get('school.phone', '০১৭১৭-৭২৮৭৭৯');

        return $this->pdfService->renderView('pdf.admission-form', [
            'form' => $form,
            'logoDataUri' => $logoDataUri,
            'photoDataUri' => $photoDataUri,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বর্ণমালা মডেল স্কুল'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'Barnomala Model School'),
            'schoolAddress' => $shortAddress,
            'schoolPhone' => $schoolPhone,
        ], [
            'margin_left' => 6,
            'margin_right' => 6,
            'margin_top' => 6,
            'margin_bottom' => 6,
            'default_font' => 'hindsiliguri',
            'autoScriptToLang' => false,
            'autoLangToFont' => false,
            'watermark_image' => $logoFile,
            'watermark_alpha' => 0.08,
            'watermark_size' => [95, 95],
            'watermark_position' => 'C',
        ]);
    }

    private function resolveLogoPath(): ?string
    {
        $customLogo = $this->settings->get('school.logo_path');
        if (is_string($customLogo) && $customLogo !== '' && Storage::disk('public')->exists($customLogo)) {
            return Storage::disk('public')->path($customLogo);
        }

        $defaultLogo = public_path('images/school-logo.jpg');

        return is_file($defaultLogo) ? $defaultLogo : null;
    }

    private function resolvePhotoDataUri(?string $photoPath): ?string
    {
        if (! $photoPath) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($photoPath)) {
                $mime = Storage::disk($disk)->mimeType($photoPath) ?: 'image/jpeg';

                return "data:{$mime};base64,".base64_encode((string) Storage::disk($disk)->get($photoPath));
            }
        }

        return null;
    }
}
