<?php

namespace App\Domains\Audit\Services;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\FeeScheme;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AuditLogPresenter
{
    /**
     * Bilingual labels and UI badge tones for known audit event codes.
     *
     * @var array<string, array{title: string, title_bn: string, tone: string}>
     */
    private const EVENT_CATALOG = [
        'auth.login.success' => ['title' => 'Signed in', 'title_bn' => 'সফল লগইন', 'tone' => 'success'],
        'auth.login.failed' => ['title' => 'Failed login attempt', 'title_bn' => 'লগইন প্রচেষ্টা ব্যর্থ', 'tone' => 'danger'],
        'auth.login.blocked_inactive' => ['title' => 'Blocked inactive login', 'title_bn' => 'নিষ্ক্রিয় অ্যাকাউন্টে লগইন বাধাগ্রস্ত', 'tone' => 'warning'],
        'auth.logout' => ['title' => 'Signed out', 'title_bn' => 'লগআউট সম্পন্ন', 'tone' => 'neutral'],
        'auth.password.changed' => ['title' => 'Password changed', 'title_bn' => 'পাসওয়ার্ড পরিবর্তন', 'tone' => 'info'],
        'auth.password_reset.requested' => ['title' => 'Password reset token issued', 'title_bn' => 'পাসওয়ার্ড রিসেট টোকেন তৈরি', 'tone' => 'warning'],
        'auth.password.reset_completed' => ['title' => 'Password reset completed', 'title_bn' => 'পাসওয়ার্ড রিসেট সম্পন্ন', 'tone' => 'info'],

        'user.created' => ['title' => 'User account created', 'title_bn' => 'ব্যবহারকারী তৈরি হয়েছে', 'tone' => 'success'],
        'user.updated' => ['title' => 'User account updated', 'title_bn' => 'ব্যবহারকারীর তথ্য হালনাগাদ', 'tone' => 'info'],
        'user.activated' => ['title' => 'User account activated', 'title_bn' => 'ব্যবহারকারী সক্রিয় করা হয়েছে', 'tone' => 'success'],
        'user.deactivated' => ['title' => 'User account deactivated', 'title_bn' => 'ব্যবহারকারী নিষ্ক্রিয় করা হয়েছে', 'tone' => 'warning'],
        'user.temporary_password_issued' => ['title' => 'Temporary password issued', 'title_bn' => 'অস্থায়ী পাসওয়ার্ড প্রদান', 'tone' => 'warning'],

        'role.created' => ['title' => 'Role created', 'title_bn' => 'নতুন ভূমিকা তৈরি', 'tone' => 'success'],
        'role.updated' => ['title' => 'Role permissions updated', 'title_bn' => 'ভূমিকা ও অনুমতি হালনাগাদ', 'tone' => 'info'],

        'settings.updated' => ['title' => 'School settings updated', 'title_bn' => 'বিদ্যালয় সেটিংস হালনাগাদ', 'tone' => 'info'],
        'settings.branding_updated' => ['title' => 'School branding updated', 'title_bn' => 'বিদ্যালয়ের লোগো/ব্র্যান্ডিং হালনাগাদ', 'tone' => 'info'],

        'academic_session.created' => ['title' => 'Academic session created', 'title_bn' => 'শিক্ষাবর্ষ তৈরি হয়েছে', 'tone' => 'success'],
        'academic_session.updated' => ['title' => 'Academic session updated', 'title_bn' => 'শিক্ষাবর্ষ হালনাগাদ', 'tone' => 'info'],
        'academic_session.activated' => ['title' => 'Academic session activated', 'title_bn' => 'বর্তমান শিক্ষাবর্ষ নির্ধারণ', 'tone' => 'success'],
        'academic_session.closed' => ['title' => 'Academic session closed', 'title_bn' => 'শিক্ষাবর্ষ বন্ধ করা হয়েছে', 'tone' => 'warning'],

        'school_class.created' => ['title' => 'Class created', 'title_bn' => 'নতুন শ্রেণি তৈরি', 'tone' => 'success'],
        'school_class.updated' => ['title' => 'Class updated', 'title_bn' => 'শ্রেণি হালনাগাদ', 'tone' => 'info'],
        'school_class.reordered' => ['title' => 'Classes reordered', 'title_bn' => 'শ্রেণির ক্রম পরিবর্তন', 'tone' => 'neutral'],
        'school_class.activated' => ['title' => 'Class activated', 'title_bn' => 'শ্রেণি সক্রিয় করা হয়েছে', 'tone' => 'success'],
        'school_class.deactivated' => ['title' => 'Class deactivated', 'title_bn' => 'শ্রেণি নিষ্ক্রিয় করা হয়েছে', 'tone' => 'warning'],

        'section.created' => ['title' => 'Section created', 'title_bn' => 'নতুন শাখা তৈরি', 'tone' => 'success'],
        'section.updated' => ['title' => 'Section updated', 'title_bn' => 'শাখা হালনাগাদ', 'tone' => 'info'],

        'subject.created' => ['title' => 'Subject created', 'title_bn' => 'নতুন বিষয় তৈরি', 'tone' => 'success'],
        'subject.updated' => ['title' => 'Subject updated', 'title_bn' => 'বিষয় হালনাগাদ', 'tone' => 'info'],
        'class_subject.assigned' => ['title' => 'Subject assigned to class', 'title_bn' => 'শ্রেণিতে বিষয় নির্ধারণ', 'tone' => 'info'],
        'teacher_profile.upserted' => ['title' => 'Teacher profile saved', 'title_bn' => 'শিক্ষক প্রোফাইল সংরক্ষণ', 'tone' => 'info'],
        'teacher_assignment.created' => ['title' => 'Teacher assigned', 'title_bn' => 'শিক্ষক নিয়োগ/দায়িত্ব প্রদান', 'tone' => 'info'],

        'admission.submitted' => ['title' => 'Admission application submitted', 'title_bn' => 'ভর্তি আবেদন জমা হয়েছে', 'tone' => 'info'],
        'admission.under_review' => ['title' => 'Admission marked under review', 'title_bn' => 'ভর্তি আবেদন পর্যালোচনাধীন', 'tone' => 'warning'],
        'admission.approved' => ['title' => 'Admission approved', 'title_bn' => 'ভর্তি আবেদন অনুমোদিত', 'tone' => 'success'],
        'admission.rejected' => ['title' => 'Admission rejected', 'title_bn' => 'ভর্তি আবেদন প্রত্যাখ্যাত', 'tone' => 'danger'],

        'student.created' => ['title' => 'Student profile created', 'title_bn' => 'শিক্ষার্থী প্রোফাইল তৈরি', 'tone' => 'success'],
        'student.updated' => ['title' => 'Student profile updated', 'title_bn' => 'শিক্ষার্থীর তথ্য হালনাগাদ', 'tone' => 'info'],
        'student.status_changed' => ['title' => 'Student status changed', 'title_bn' => 'শিক্ষার্থীর অবস্থা পরিবর্তন', 'tone' => 'warning'],
        'student.guardian_linked' => ['title' => 'Guardian linked to student', 'title_bn' => 'শিক্ষার্থীর সাথে অভিভাবক যুক্ত', 'tone' => 'info'],
        'student.guardian_verified' => ['title' => 'Guardian link verified', 'title_bn' => 'অভিভাবক যাচাইকৃত', 'tone' => 'success'],
        'student.guardian_unverified' => ['title' => 'Guardian link unverified', 'title_bn' => 'অভিভাবক যাচাই বাতিল', 'tone' => 'warning'],
        'student.document_uploaded' => ['title' => 'Student document uploaded', 'title_bn' => 'শিক্ষার্থীর নথি আপলোড', 'tone' => 'info'],
        'student.enrolled' => ['title' => 'Student enrolled', 'title_bn' => 'শিক্ষার্থী শ্রেণিতে ভর্তি হয়েছে', 'tone' => 'success'],

        'fee_type.created' => ['title' => 'Fee type created', 'title_bn' => 'নতুন ফি ধরন তৈরি', 'tone' => 'success'],
        'fee_type.updated' => ['title' => 'Fee type updated', 'title_bn' => 'ফি ধরন হালনাগাদ', 'tone' => 'info'],
        'fee_structure.upserted' => ['title' => 'Fee structure updated', 'title_bn' => 'ফি কাঠামো নির্ধারিত', 'tone' => 'info'],
        'fee_scheme.created' => ['title' => 'Fee concession scheme created', 'title_bn' => 'ফি ছাড় স্কিম তৈরি হয়েছে', 'tone' => 'success'],
        'fee_scheme.updated' => ['title' => 'Fee concession scheme updated', 'title_bn' => 'ফি ছাড় স্কিম হালনাগাদ', 'tone' => 'info'],
        'student_fee_scheme.assigned' => ['title' => 'Concession scheme assigned', 'title_bn' => 'শিক্ষার্থীকে ছাড় স্কিম প্রদান', 'tone' => 'info'],
        'student_fee_scheme.revoked' => ['title' => 'Concession scheme revoked', 'title_bn' => 'শিক্ষার্থীর ছাড় স্কিম বাতিল', 'tone' => 'warning'],
        'fee.assigned' => ['title' => 'Fees assigned to students', 'title_bn' => 'শিক্ষার্থীদের ফি নির্ধারণ', 'tone' => 'info'],
        'payment_method.updated' => ['title' => 'Payment method updated', 'title_bn' => 'পেমেন্ট মাধ্যম হালনাগাদ', 'tone' => 'info'],

        'invoice.created' => ['title' => 'Invoice generated', 'title_bn' => 'ইনভয়েস তৈরি হয়েছে', 'tone' => 'success'],
        'invoice.cancelled' => ['title' => 'Invoice cancelled', 'title_bn' => 'ইনভয়েস বাতিল করা হয়েছে', 'tone' => 'danger'],
        'payment.collected' => ['title' => 'Payment collected', 'title_bn' => 'ফি আদায় সম্পন্ন', 'tone' => 'success'],
        'payment.reversed' => ['title' => 'Payment reversed', 'title_bn' => 'পেমেন্ট রিভার্স করা হয়েছে', 'tone' => 'danger'],

        'attendance.student.bulk_marked' => ['title' => 'Student attendance marked', 'title_bn' => 'শিক্ষার্থী হাজিরা নেওয়া হয়েছে', 'tone' => 'info'],
        'attendance.student.corrected' => ['title' => 'Student attendance corrected', 'title_bn' => 'শিক্ষার্থী হাজিরা সংশোধন', 'tone' => 'warning'],
        'attendance.staff.marked' => ['title' => 'Staff attendance marked', 'title_bn' => 'শিক্ষক-কর্মচারী হাজিরা নেওয়া হয়েছে', 'tone' => 'info'],
        'attendance.staff.corrected' => ['title' => 'Staff attendance corrected', 'title_bn' => 'শিক্ষক-কর্মচারী হাজিরা সংশোধন', 'tone' => 'warning'],

        'routine.created' => ['title' => 'Class routine created', 'title_bn' => 'ক্লাস রুটিন তৈরি হয়েছে', 'tone' => 'success'],
        'routine.entry_saved' => ['title' => 'Routine period saved', 'title_bn' => 'রুটিন পিরিয়ড সংরক্ষণ', 'tone' => 'info'],
        'routine.published' => ['title' => 'Class routine published', 'title_bn' => 'ক্লাস রুটিন প্রকাশিত', 'tone' => 'success'],
        'routine.unpublished' => ['title' => 'Class routine unpublished', 'title_bn' => 'ক্লাস রুটিন অপ্রকাশিত', 'tone' => 'warning'],
        'academic_event.created' => ['title' => 'Academic event added', 'title_bn' => 'একাডেমিক ইভেন্ট যোগ হয়েছে', 'tone' => 'success'],

        'exam_type.created' => ['title' => 'Exam type created', 'title_bn' => 'পরীক্ষার ধরন তৈরি', 'tone' => 'success'],
        'grading_scale.created' => ['title' => 'Grading scale created', 'title_bn' => 'গ্রেডিং স্কেল তৈরি', 'tone' => 'success'],
        'exam.created' => ['title' => 'Examination created', 'title_bn' => 'নতুন পরীক্ষা তৈরি', 'tone' => 'success'],
        'exam_subject.configured' => ['title' => 'Exam subject configured', 'title_bn' => 'পরীক্ষার বিষয় নির্ধারণ', 'tone' => 'info'],
        'exam.marks_entered' => ['title' => 'Exam marks entered', 'title_bn' => 'পরীক্ষার নম্বর এন্ট্রি', 'tone' => 'info'],
        'exam.marks_submitted' => ['title' => 'Exam marks submitted', 'title_bn' => 'পরীক্ষার নম্বর জমা হয়েছে', 'tone' => 'info'],
        'exam.marks_verified' => ['title' => 'Exam marks verified', 'title_bn' => 'পরীক্ষার নম্বর যাচাই হয়েছে', 'tone' => 'success'],
        'exam.results_calculated' => ['title' => 'Exam results calculated', 'title_bn' => 'ফলাফল হিসাব সম্পন্ন', 'tone' => 'info'],
        'exam.approved' => ['title' => 'Exam results approved', 'title_bn' => 'ফলাফল অনুমোদিত', 'tone' => 'success'],
        'exam.published' => ['title' => 'Exam results published', 'title_bn' => 'ফলাফল প্রকাশিত', 'tone' => 'success'],
        'exam.unpublished' => ['title' => 'Exam results unpublished', 'title_bn' => 'ফলাফল প্রত্যাহার করা হয়েছে', 'tone' => 'warning'],

        'promotion_rule.created' => ['title' => 'Promotion rule created', 'title_bn' => 'পদোন্নতি নীতিমালা তৈরি', 'tone' => 'success'],
        'promotion.executed' => ['title' => 'Student promotion executed', 'title_bn' => 'শিক্ষার্থী প্রোমোশন সম্পন্ন', 'tone' => 'success'],

        'cms.notice_created' => ['title' => 'Notice published', 'title_bn' => 'নতুন নোটিশ প্রকাশিত', 'tone' => 'success'],
        'cms.notice_updated' => ['title' => 'Notice updated', 'title_bn' => 'নোটিশ হালনাগাদ', 'tone' => 'info'],
        'cms.album_created' => ['title' => 'Gallery album created', 'title_bn' => 'গ্যালারি অ্যালবাম তৈরি', 'tone' => 'success'],
        'cms.download_uploaded' => ['title' => 'Download file uploaded', 'title_bn' => 'ডাউনলোড ফাইল আপলোড', 'tone' => 'success'],
        'cms.page_saved' => ['title' => 'Website page updated', 'title_bn' => 'ওয়েবসাইট পেজ হালনাগাদ', 'tone' => 'info'],

        'homework.created' => ['title' => 'Homework assigned', 'title_bn' => 'বাড়ির কাজ দেওয়া হয়েছে', 'tone' => 'success'],
        'library.book_added' => ['title' => 'Library book added', 'title_bn' => 'লাইব্রেরিতে বই যোগ হয়েছে', 'tone' => 'success'],
        'library.book_issued' => ['title' => 'Library book issued', 'title_bn' => 'বই ইস্যু করা হয়েছে', 'tone' => 'info'],
        'library.book_returned' => ['title' => 'Library book returned', 'title_bn' => 'বই ফেরত নেওয়া হয়েছে', 'tone' => 'success'],
        'certificate.issued' => ['title' => 'Certificate issued', 'title_bn' => 'সনদ/প্রত্যয়নপত্র ইস্যু হয়েছে', 'tone' => 'success'],
        'certificate.cancelled' => ['title' => 'Certificate cancelled', 'title_bn' => 'সনদ/প্রত্যয়নপত্র বাতিল', 'tone' => 'danger'],
    ];

    /**
     * Attach batch-resolved presentation metadata to a collection of AuditLog models.
     *
     * @param  Collection<int, AuditLog>  $logs
     */
    public function attachPresentations(Collection $logs): void
    {
        if ($logs->isEmpty()) {
            return;
        }

        $lookups = $this->loadLookups($logs);

        foreach ($logs as $log) {
            $log->presentation = $this->present($log, $lookups);
        }
    }

    /**
     * Build dashboard-ready recent activity items from a collection of AuditLog models.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return array<int, array<string, mixed>>
     */
    public function presentDashboardItems(Collection $logs): array
    {
        $this->attachPresentations($logs);

        return $logs->map(function (AuditLog $log): array {
            $presentation = $log->presentation ?? $this->present($log);

            return [
                'id' => $log->id,
                'event' => $log->event,
                'actor' => $log->actor ? [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'name_bn' => $log->actor->name_bn,
                ] : null,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'reason' => $log->reason,
                'created_at' => $log->created_at?->toIso8601String(),
                ...$presentation,
            ];
        })->values()->all();
    }

    /**
     * Present a single AuditLog entry into localized labels, context detail, and actor attribution.
     *
     * @param  array<string, array<int, mixed>>  $lookups
     * @return array{
     *     title: string,
     *     title_bn: string,
     *     detail: ?string,
     *     detail_bn: ?string,
     *     actor_label: string,
     *     actor_label_bn: string,
     *     tone: string
     * }
     */
    public function present(AuditLog $log, array $lookups = []): array
    {
        if ($lookups === []) {
            $lookups = $this->loadLookups(collect([$log]));
        }

        $catalogEntry = self::EVENT_CATALOG[$log->event] ?? null;
        $title = $catalogEntry['title'] ?? $this->humanizeEvent($log->event);
        $titleBn = $catalogEntry['title_bn'] ?? $title;
        $tone = $catalogEntry['tone'] ?? 'neutral';

        [$actorLabel, $actorLabelBn] = $this->resolveActorLabels($log);
        [$detail, $detailBn] = $this->resolveDetails($log, $lookups);

        return [
            'title' => $title,
            'title_bn' => $titleBn,
            'detail' => $detail,
            'detail_bn' => $detailBn,
            'actor_label' => $actorLabel,
            'actor_label_bn' => $actorLabelBn,
            'tone' => $tone,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveActorLabels(AuditLog $log): array
    {
        if ($log->event === 'auth.login.failed') {
            return ['Unauthenticated', 'অযাচাইকৃত প্রচেষ্টা'];
        }

        if ($log->actor !== null) {
            return [
                $log->actor->name,
                $log->actor->name_bn ?: $log->actor->name,
            ];
        }

        if ($log->event === 'admission.submitted') {
            return ['Public Applicant', 'অনলাইন আবেদনকারী'];
        }

        return ['System', 'সিস্টেম'];
    }

    /**
     * @param  array<string, array<int, mixed>>  $lookups
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveDetails(AuditLog $log, array $lookups): array
    {
        $new = is_array($log->new_values) ? $log->new_values : [];

        if ($log->event === 'auth.login.failed') {
            $identifier = $this->nonEmptyString($new['identifier'] ?? null);
            $targetUser = null;

            if ($log->auditable_type === User::class && $log->auditable_id !== null) {
                $targetUser = $lookups['users'][$log->auditable_id] ?? null;
            } elseif ($log->actor !== null) {
                $targetUser = $log->actor;
            }

            if ($identifier !== null && $targetUser instanceof User) {
                $targetBn = $targetUser->name_bn ?: $targetUser->name;

                return [
                    "{$identifier} ({$targetUser->name})",
                    "{$identifier} ({$targetBn})",
                ];
            }

            if ($identifier !== null) {
                return [$identifier, $identifier];
            }
        }

        if (in_array($log->event, ['auth.login.success', 'auth.logout', 'auth.password.changed'], true)) {
            return [null, null];
        }

        if ($log->event === 'auth.login.blocked_inactive') {
            if ($log->actor !== null) {
                $nameBn = $log->actor->name_bn ?: $log->actor->name;

                return [$log->actor->name, $nameBn];
            }
        }

        if (in_array($log->event, ['auth.password_reset.requested', 'auth.password.reset_completed'], true)) {
            if ($log->auditable_type === User::class && $log->auditable_id !== null) {
                $targetUser = $lookups['users'][$log->auditable_id] ?? null;
                if ($targetUser instanceof User) {
                    $nameBn = $targetUser->name_bn ?: $targetUser->name;

                    return [$targetUser->name, $nameBn];
                }
            }
        }

        if ($log->event === 'fee_scheme.created') {
            $scheme = is_array($new['scheme'] ?? null) ? $new['scheme'] : [];
            $name = $this->nonEmptyString($scheme['name'] ?? null);
            $nameBn = $this->nonEmptyString($scheme['name_bn'] ?? null) ?? $name;
            $code = $this->nonEmptyString($scheme['code'] ?? null);

            if ($name !== null) {
                $suffix = $code !== null ? " ({$code})" : '';

                return [$name.$suffix, ($nameBn ?? $name).$suffix];
            }
        }

        if (in_array($log->event, ['fee_scheme.updated', 'fee_type.created', 'fee_type.updated'], true)) {
            $name = $this->nonEmptyString($new['name'] ?? null);
            $nameBn = $this->nonEmptyString($new['name_bn'] ?? null) ?? $name;
            $code = $this->nonEmptyString($new['code'] ?? null);

            if ($name !== null) {
                $suffix = $code !== null ? " ({$code})" : '';

                return [$name.$suffix, ($nameBn ?? $name).$suffix];
            }
        }

        if ($log->event === 'fee_structure.upserted') {
            $feeType = isset($new['fee_type_id']) ? ($lookups['fee_types'][(int) $new['fee_type_id']] ?? null) : null;
            $schoolClass = isset($new['school_class_id']) ? ($lookups['classes'][(int) $new['school_class_id']] ?? null) : null;
            $section = isset($new['section_id']) ? ($lookups['sections'][(int) $new['section_id']] ?? null) : null;

            $partsEn = [];
            $partsBn = [];

            if ($feeType instanceof FeeType) {
                $partsEn[] = $feeType->name;
                $partsBn[] = $feeType->name_bn ?: $feeType->name;
            }

            if ($schoolClass instanceof SchoolClass) {
                $classLabelEn = $schoolClass->name;
                $classLabelBn = $schoolClass->name_bn ?: $schoolClass->name;
                if ($section instanceof Section) {
                    $classLabelEn .= ' - '.$section->name;
                    $classLabelBn .= ' - '.($section->name_bn ?: $section->name);
                }
                $partsEn[] = $classLabelEn;
                $partsBn[] = $classLabelBn;
            } elseif ($feeType instanceof FeeType) {
                $partsEn[] = 'All Classes';
                $partsBn[] = 'সকল শ্রেণি';
            }

            $amount = isset($new['amount']) ? '৳'.number_format((float) $new['amount'], 2) : null;
            $en = implode(' — ', $partsEn);
            $bn = implode(' — ', $partsBn);

            if ($en !== '') {
                return [
                    $amount !== null ? "{$en} ({$amount})" : $en,
                    $amount !== null ? "{$bn} ({$amount})" : $bn,
                ];
            }
        }

        if (in_array($log->event, ['student_fee_scheme.assigned', 'student_fee_scheme.revoked'], true)) {
            $studentId = isset($new['student_id']) ? (int) $new['student_id'] : null;
            $schemeId = isset($new['fee_scheme_id']) ? (int) $new['fee_scheme_id'] : null;
            $student = $studentId !== null ? ($lookups['students'][$studentId] ?? null) : null;
            $scheme = $schemeId !== null ? ($lookups['fee_schemes'][$schemeId] ?? null) : null;

            $enParts = [];
            $bnParts = [];
            if ($student instanceof Student) {
                $enParts[] = $student->name;
                $bnParts[] = $student->name_bn ?: $student->name;
            }
            if ($scheme instanceof FeeScheme) {
                $enParts[] = $scheme->name;
                $bnParts[] = $scheme->name_bn ?: $scheme->name;
            }
            if ($enParts !== []) {
                $reason = $this->nonEmptyString($log->reason);
                $en = implode(' — ', $enParts).($reason !== null ? " ({$reason})" : '');
                $bn = implode(' — ', $bnParts).($reason !== null ? " ({$reason})" : '');

                return [$en, $bn];
            }
        }

        if ($log->event === 'fee.assigned') {
            $feeType = isset($new['fee_type_id']) ? ($lookups['fee_types'][(int) $new['fee_type_id']] ?? null) : null;
            $periodKey = $this->nonEmptyString($new['period_key'] ?? null);
            $count = isset($new['assigned_count']) ? (int) $new['assigned_count'] : null;

            $partsEn = [];
            $partsBn = [];
            if ($feeType instanceof FeeType) {
                $partsEn[] = $feeType->name;
                $partsBn[] = $feeType->name_bn ?: $feeType->name;
            }
            if ($periodKey !== null) {
                $partsEn[] = $periodKey;
                $partsBn[] = $periodKey;
            }
            if ($count !== null) {
                $partsEn[] = "{$count} students";
                $partsBn[] = "{$count} জন শিক্ষার্থী";
            }
            if ($partsEn !== []) {
                return [implode(' • ', $partsEn), implode(' • ', $partsBn)];
            }
        }

        if (in_array($log->event, ['invoice.created', 'invoice.cancelled'], true)) {
            $inv = $this->nonEmptyString($new['invoice_number'] ?? null);
            $invoiceModel = $log->auditable_type === Invoice::class && $log->auditable_id !== null
                ? ($lookups['invoices'][$log->auditable_id] ?? null)
                : null;
            if ($inv === null && $invoiceModel instanceof Invoice) {
                $inv = $invoiceModel->invoice_number;
            }
            $total = isset($new['total_payable']) ? '৳'.number_format((float) $new['total_payable'], 2) : null;
            $reason = $this->nonEmptyString($log->reason);
            if ($inv !== null) {
                $extra = $total ?? $reason;
                $text = $extra !== null ? "{$inv} ({$extra})" : $inv;

                return [$text, $text];
            }
        }

        if (in_array($log->event, ['payment.collected', 'payment.reversed'], true)) {
            $ref = $this->nonEmptyString($new['payment_reference'] ?? null);
            $paymentModel = $log->auditable_type === Payment::class && $log->auditable_id !== null
                ? ($lookups['payments'][$log->auditable_id] ?? null)
                : null;
            if ($ref === null && $paymentModel instanceof Payment) {
                $ref = $paymentModel->payment_reference;
            }
            $amt = isset($new['amount']) ? '৳'.number_format((float) $new['amount'], 2) : null;
            $reason = $this->nonEmptyString($log->reason);
            if ($ref !== null || $amt !== null) {
                $extra = $amt ?? $reason;
                $text = trim(($ref ?? '').($extra !== null ? " ({$extra})" : ''));

                return [$text, $text];
            }
        }

        if ($log->event === 'promotion.executed') {
            $src = isset($new['source_class_id']) ? ($lookups['classes'][(int) $new['source_class_id']] ?? null) : null;
            $dst = isset($new['destination_class_id']) ? ($lookups['classes'][(int) $new['destination_class_id']] ?? null) : null;
            $count = isset($new['record_count']) ? (int) $new['record_count'] : null;

            if ($src instanceof SchoolClass && $dst instanceof SchoolClass) {
                $en = "{$src->name} → {$dst->name}".($count !== null ? " ({$count})" : '');
                $bn = ($src->name_bn ?: $src->name).' → '.($dst->name_bn ?: $dst->name).($count !== null ? " ({$count})" : '');

                return [$en, $bn];
            }
        }

        if (str_starts_with($log->event, 'student.')) {
            $name = $this->nonEmptyString($new['name'] ?? null);
            $code = $this->nonEmptyString($new['student_id_code'] ?? null);
            $studentModel = $log->auditable_type === Student::class && $log->auditable_id !== null
                ? ($lookups['students'][$log->auditable_id] ?? null)
                : null;
            $nameBn = $name;
            if ($studentModel instanceof Student) {
                $name ??= $studentModel->name;
                $nameBn = $studentModel->name_bn ?: $name;
                $code ??= $studentModel->student_id_code;
            }
            $status = $this->nonEmptyString($new['status'] ?? null);
            if ($name !== null || $code !== null) {
                $suffix = $code !== null ? " ({$code})" : '';
                $statusSuffix = $status !== null ? " — {$status}" : '';

                return [
                    trim(($name ?? '').$suffix.$statusSuffix),
                    trim(($nameBn ?? $name ?? '').$suffix.$statusSuffix),
                ];
            }
            if ($status !== null) {
                return ["Status: {$status}", "অবস্থা: {$status}"];
            }
        }

        if (str_starts_with($log->event, 'admission.')) {
            $appNo = $this->nonEmptyString($new['application_no'] ?? null);
            $appModel = $log->auditable_type === AdmissionApplication::class && $log->auditable_id !== null
                ? ($lookups['admissions'][$log->auditable_id] ?? null)
                : null;
            if ($appModel instanceof AdmissionApplication) {
                $appNo ??= $appModel->application_no;
            }
            $studentName = $appModel instanceof AdmissionApplication ? $appModel->student_name : null;
            $studentNameBn = $appModel instanceof AdmissionApplication ? ($appModel->student_name_bn ?: $appModel->student_name) : null;
            $reason = $this->nonEmptyString($log->reason);

            if ($appNo !== null) {
                $en = $studentName !== null ? "{$appNo} — {$studentName}" : $appNo;
                $bn = $studentNameBn !== null ? "{$appNo} — {$studentNameBn}" : $appNo;
                if ($reason !== null) {
                    $en .= " ({$reason})";
                    $bn .= " ({$reason})";
                }

                return [$en, $bn];
            }
        }

        if (str_starts_with($log->event, 'exam.') && $log->auditable_type === Exam::class && $log->auditable_id !== null) {
            $exam = $lookups['exams'][$log->auditable_id] ?? null;
            if ($exam instanceof Exam) {
                $reason = $this->nonEmptyString($log->reason);
                $en = $exam->name.($reason !== null ? " ({$reason})" : '');
                $bn = ($exam->name_bn ?: $exam->name).($reason !== null ? " ({$reason})" : '');

                return [$en, $bn];
            }
        }

        if ($log->event === 'settings.updated') {
            $keys = array_keys($new);
            if ($keys !== []) {
                $summary = implode(', ', array_slice($keys, 0, 3)).(count($keys) > 3 ? '…' : '');

                return [$summary, $summary];
            }
        }

        $generic = $this->extractGenericLabel($new, $log->reason);
        if ($generic !== null) {
            return $generic;
        }

        if ($log->auditable_type === User::class && $log->auditable_id !== null) {
            $targetUser = $lookups['users'][$log->auditable_id] ?? null;
            if ($targetUser instanceof User) {
                return [$targetUser->name, $targetUser->name_bn ?: $targetUser->name];
            }
        }

        if ($log->auditable_type !== null && $log->auditable_id !== null) {
            $modelLabel = Str::headline(class_basename($log->auditable_type)).' #'.$log->auditable_id;

            return [$modelLabel, $modelLabel];
        }

        return [null, null];
    }

    /**
     * @param  array<string, mixed>  $new
     * @return array{0: string, 1: string}|null
     */
    private function extractGenericLabel(array $new, ?string $reason): ?array
    {
        $title = $this->nonEmptyString($new['title'] ?? null)
            ?? $this->nonEmptyString($new['name'] ?? null)
            ?? $this->nonEmptyString($new['certificate_number'] ?? null)
            ?? $this->nonEmptyString($new['slug'] ?? null)
            ?? $this->nonEmptyString($new['attendance_date'] ?? null);

        $titleBn = $this->nonEmptyString($new['title_bn'] ?? null)
            ?? $this->nonEmptyString($new['name_bn'] ?? null)
            ?? $title;

        $code = $this->nonEmptyString($new['code'] ?? null)
            ?? $this->nonEmptyString($new['student_id_code'] ?? null);

        $cleanReason = $this->nonEmptyString($reason);

        if ($title !== null) {
            $suffix = $code !== null ? " ({$code})" : '';
            $reasonSuffix = $cleanReason !== null ? " — {$cleanReason}" : '';

            return [$title.$suffix.$reasonSuffix, ($titleBn ?? $title).$suffix.$reasonSuffix];
        }

        if ($cleanReason !== null) {
            return [$cleanReason, $cleanReason];
        }

        return null;
    }

    /**
     * Batch-load all referenced lookup records for a collection of audit logs.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return array<string, array<int, mixed>>
     */
    private function loadLookups(Collection $logs): array
    {
        $userIds = [];
        $feeTypeIds = [];
        $classIds = [];
        $sectionIds = [];
        $sessionIds = [];
        $studentIds = [];
        $feeSchemeIds = [];
        $subjectIds = [];
        $admissionIds = [];
        $invoiceIds = [];
        $paymentIds = [];
        $examIds = [];

        foreach ($logs as $log) {
            if ($log->auditable_type === User::class && $log->auditable_id !== null) {
                $userIds[] = (int) $log->auditable_id;
            } elseif ($log->auditable_type === Student::class && $log->auditable_id !== null) {
                $studentIds[] = (int) $log->auditable_id;
            } elseif ($log->auditable_type === AdmissionApplication::class && $log->auditable_id !== null) {
                $admissionIds[] = (int) $log->auditable_id;
            } elseif ($log->auditable_type === Invoice::class && $log->auditable_id !== null) {
                $invoiceIds[] = (int) $log->auditable_id;
            } elseif ($log->auditable_type === Payment::class && $log->auditable_id !== null) {
                $paymentIds[] = (int) $log->auditable_id;
            } elseif ($log->auditable_type === Exam::class && $log->auditable_id !== null) {
                $examIds[] = (int) $log->auditable_id;
            }

            $new = is_array($log->new_values) ? $log->new_values : [];
            if (isset($new['fee_type_id'])) {
                $feeTypeIds[] = (int) $new['fee_type_id'];
            }
            if (isset($new['school_class_id'])) {
                $classIds[] = (int) $new['school_class_id'];
            }
            if (isset($new['source_class_id'])) {
                $classIds[] = (int) $new['source_class_id'];
            }
            if (isset($new['destination_class_id'])) {
                $classIds[] = (int) $new['destination_class_id'];
            }
            if (isset($new['section_id'])) {
                $sectionIds[] = (int) $new['section_id'];
            }
            if (isset($new['academic_session_id'])) {
                $sessionIds[] = (int) $new['academic_session_id'];
            }
            if (isset($new['student_id'])) {
                $studentIds[] = (int) $new['student_id'];
            }
            if (isset($new['fee_scheme_id'])) {
                $feeSchemeIds[] = (int) $new['fee_scheme_id'];
            }
            if (isset($new['subject_id'])) {
                $subjectIds[] = (int) $new['subject_id'];
            }
        }

        return [
            'users' => $this->fetchKeyed(User::class, $userIds, ['id', 'name', 'name_bn']),
            'fee_types' => $this->fetchKeyed(FeeType::class, $feeTypeIds, ['id', 'name', 'name_bn', 'code']),
            'classes' => $this->fetchKeyed(SchoolClass::class, $classIds, ['id', 'name', 'name_bn', 'code']),
            'sections' => $this->fetchKeyed(Section::class, $sectionIds, ['id', 'name', 'name_bn']),
            'sessions' => $this->fetchKeyed(AcademicSession::class, $sessionIds, ['id', 'name', 'name_bn']),
            'students' => $this->fetchKeyed(Student::class, $studentIds, ['id', 'name', 'name_bn', 'student_id_code']),
            'fee_schemes' => $this->fetchKeyed(FeeScheme::class, $feeSchemeIds, ['id', 'name', 'name_bn', 'code']),
            'subjects' => $this->fetchKeyed(Subject::class, $subjectIds, ['id', 'name', 'name_bn', 'code']),
            'admissions' => $this->fetchKeyed(AdmissionApplication::class, $admissionIds, ['id', 'application_no', 'student_name', 'student_name_bn']),
            'invoices' => $this->fetchKeyed(Invoice::class, $invoiceIds, ['id', 'invoice_number']),
            'payments' => $this->fetchKeyed(Payment::class, $paymentIds, ['id', 'payment_reference']),
            'exams' => $this->fetchKeyed(Exam::class, $examIds, ['id', 'name', 'name_bn']),
        ];
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<int>  $ids
     * @param  list<string>  $columns
     * @return array<int, mixed>
     */
    private function fetchKeyed(string $modelClass, array $ids, array $columns): array
    {
        $uniqueIds = array_values(array_unique(array_filter($ids, fn (int $id): bool => $id > 0)));
        if ($uniqueIds === []) {
            return [];
        }

        return $modelClass::query()
            ->whereIn('id', $uniqueIds)
            ->get($columns)
            ->keyBy('id')
            ->all();
    }

    private function humanizeEvent(string $event): string
    {
        return Str::headline(str_replace('.', ' ', $event));
    }

    private function nonEmptyString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
