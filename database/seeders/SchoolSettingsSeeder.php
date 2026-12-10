<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class SchoolSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // School Identity (from Barnomala Model School logo & flyer)
            ['school', 'school.name_bn', 'বর্ণমালা মডেল স্কুল', 'string', true],
            ['school', 'school.name_en', 'Barnomala Model School', 'string', true],
            ['school', 'school.eiin', '', 'string', true],
            ['school', 'school.established_year', '2026', 'string', true],
            ['school', 'school.logo_path', 'branding/school-logo.jpg', 'file', true],
            ['school', 'school.seal_path', null, 'file', true],
            ['school', 'school.address_bn', 'পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম।', 'text', true],
            ['school', 'school.address_en', 'Pandul-Khochabari Road, Ulipur, Kurigram', 'text', true],
            ['school', 'school.short_address_bn', 'পান্ডুল, উলিপুর, কুড়িগ্রাম', 'string', true],
            ['school', 'school.phone', '01717-728779', 'string', true],
            ['school', 'school.email', 'barnomalamodelschool@gmail.com', 'string', true],

            // Dynamic Landing Page & Brochure Content
            ['website', 'website.bismillah_text', 'বিস্‌মিল্লাহির রাহ্‌মানির রাহিম', 'string', true],
            ['website', 'website.admission_badge_bn', 'নার্সারি থেকে ৫ম শ্রেণি পর্যন্ত — ভর্তি চলছে', 'string', true],
            ['website', 'website.admission_badge_en', 'Admissions Open: Nursery to Class 5', 'string', true],
            ['website', 'website.hero_title_bn', 'বর্ণমালা মডেল স্কুল — সম্পূর্ণ নিরিবিলি ও মনোরম পরিবেশে মানসম্মত শিক্ষা', 'string', true],
            ['website', 'website.hero_title_en', 'Barnomala Model School — Quality Education in a Peaceful Environment', 'string', true],
            ['website', 'website.hero_subtitle_bn', 'দক্ষ ও অভিজ্ঞ শিক্ষকমণ্ডলী দ্বারা পরিচালিত, পাঠ পরিকল্পনা অনুযায়ী প্রতিদিনের পড়া ক্লাসেই শেষ করানো এবং ৫ম শ্রেণির বৃত্তির বিশেষ কোচিংসহ সুশৃঙ্খল শিক্ষাপ্রতিষ্ঠান।', 'text', true],
            ['website', 'website.hero_subtitle_en', 'Guided by experienced teachers with daily in-class lesson completion, Arabic education, monthly guardian meetings, and Class 5 scholarship coaching.', 'text', true],
            ['website', 'website.features_title_bn', 'প্রতিষ্ঠানের বৈশিষ্ট্যসমূহ', 'string', true],
            ['website', 'website.features_title_en', 'Key Features of Our School', 'string', true],
            ['website', 'website.features_bn', json_encode([
                'সম্পূর্ণ নিরিবিলি ও মনোরম পরিবেশে পাঠদানের ব্যবস্থা।',
                'দক্ষ ও অভিজ্ঞ শিক্ষকমণ্ডলী দ্বারা পরিচালিত।',
                'পাঠ পরিকল্পনা অনুযায়ী প্রতিদিনের পড়া ক্লাসেই শেষ করা হয়।',
                'দুর্বল ছাত্র-ছাত্রীদের অবস্থার উন্নয়নে বিশেষ যত্ন নেওয়া হয়।',
                'অভিভাবকগণের সাথে মাসিক সমাবেশের ব্যবস্থা।',
                'গরিব ও মেধাবী ছাত্র-ছাত্রীদের জন্য বিশেষ সুবিধা।',
                'ভালো ফলাফলের নিশ্চয়তা প্রদান।',
                'আরবি শিক্ষার ব্যবস্থা।',
                'শক্তিশালী কমিটি দ্বারা পরিচালিত।',
                '৫ম শ্রেণির বৃত্তির জন্য বিশেষ কোচিং ব্যবস্থা।',
            ], JSON_UNESCAPED_UNICODE), 'json', true],
            ['website', 'website.features_en', json_encode([
                'Teaching in a completely peaceful and pleasant environment.',
                'Managed and taught by skilled and experienced teachers.',
                'Daily lessons completed inside class following a structured lesson plan.',
                'Special care and attention for weaker students to improve progress.',
                'Regular monthly parent-teacher assembly meetings.',
                'Special concessions and support for underprivileged and meritorious students.',
                'Commitment to strong academic outcomes and results.',
                'Dedicated Arabic education program included.',
                'Governed by a strong, dedicated managing committee.',
                'Special coaching program for Class 5 scholarship preparation.',
            ]), 'json', true],
            ['website', 'website.admission_cta_note_bn', 'ভর্তি সংক্রান্ত তথ্যের জন্য যোগাযোগ করুন: পরিচালক, বর্ণমালা মডেল স্কুল, পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম। মোবাইল: ০১৭১৭-৭২৮৭৭৯', 'text', true],
            ['website', 'website.admission_cta_note_en', 'For admission inquiries contact: Director, Barnomala Model School, Pandul-Khochabari Road, Ulipur, Kurigram. Mobile: 01717-728779', 'text', true],
            ['website', 'website.about_bn', '২০২৬ খ্রিস্টাব্দে প্রতিষ্ঠিত বর্ণমালা মডেল স্কুল (পান্ডুল, উলিপুর, কুড়িগ্রাম) সম্পূর্ণ নিরিবিলি ও মনোরম পরিবেশে দক্ষ শিক্ষকমণ্ডলীর মাধ্যমে শিক্ষার্থীদের নৈতিক ও মানসম্মত শিক্ষা প্রদান করে আসছে।', 'text', true],
            ['website', 'website.about_en', 'Established in 2026 in Pandul, Ulipur, Kurigram, Barnomala Model School is dedicated to nurturing students with structured daily classroom learning, Arabic education, and strong values.', 'text', true],
            ['website', 'website.history_bn', 'পান্ডুল ও উলিপুর এলাকার সচেতন শিক্ষানুরাগী ও শক্তিশালী পরিচালনা কমিটির উদ্যোগে ২০২৬ সালে বর্ণমালা মডেল স্কুলের যাত্রা শুরু হয়।', 'text', true],
            ['website', 'website.history_en', 'Founded in 2026 by local educators and an active managing committee in Pandul, Ulipur, Kurigram.', 'text', true],
            ['website', 'website.mission_bn', 'পাঠ পরিকল্পনা অনুযায়ী প্রতিদিনের পড়া ক্লাসেই শেষ করে দুর্বল ও মেধাবী সকল শিক্ষার্থীর সার্বিক উন্নয়ন নিশ্চিত করা।', 'text', true],
            ['website', 'website.mission_en', 'To ensure every child masters daily lessons inside class with special care for weaker learners and support for meritorious students.', 'text', true],
            ['website', 'website.vision_bn', 'ভালো ফলাফল, আরবি ও আধুনিক শিক্ষার সমন্বয়ে কুড়িগ্রামের একটি আদর্শ মডেল শিক্ষাপ্রতিষ্ঠান হিসেবে গড়ে ওঠা।', 'text', true],
            ['website', 'website.vision_en', 'To stand as an exemplary model school in Kurigram combining strong academic results, Arabic learning, and moral discipline.', 'text', true],
            ['website', 'website.principal_name', 'পরিচালক / প্রধান শিক্ষক', 'string', true],
            ['website', 'website.principal_message_bn', 'সুশিক্ষা ও শৃঙ্খলা মানুষের প্রকৃত পরিচয়। অভিভাবকদের সাথে নিয়মিত মাসিক সমাবেশ, শ্রেণিকক্ষেই পড়া সম্পন্ন করা এবং দুর্বল শিক্ষার্থীদের প্রতি বিশেষ যত্নের মাধ্যমে আমরা ভালো ফলাফলের নিশ্চয়তা প্রদান করি।', 'text', true],
            ['website', 'website.principal_message_en', 'Quality education and discipline shape bright futures. Through monthly guardian assemblies, structured classroom teaching, and focused care, we strive for excellence for every learner.', 'text', true],
            ['website', 'website.privacy_policy_bn', 'শিক্ষার্থী ও অভিভাবকদের ব্যক্তিগত তথ্য কেবল বিদ্যালয়ের প্রাতিষ্ঠানিক ও একাডেমিক কাজে ব্যবহৃত হয়।', 'text', true],
            ['website', 'website.privacy_policy_en', 'Student and guardian data is used strictly for academic and administrative operations.', 'text', true],
            ['website', 'website.terms_bn', 'বিদ্যালয়ের অনলাইন পোর্টাল ও ভর্তি আবেদন ব্যবহারের ক্ষেত্রে সঠিক তথ্য প্রদান বাধ্যতামূলক।', 'text', true],
            ['website', 'website.terms_en', 'Accurate information is required when using admission and portal services.', 'text', true],

            // Dynamic Landing Section Visibility & Social Media Links
            ['website', 'website.show_stats_bar', '1', 'boolean', true],
            ['website', 'website.show_features_section', '1', 'boolean', true],
            ['website', 'website.show_notices_section', '1', 'boolean', true],
            ['website', 'website.show_events_section', '1', 'boolean', true],
            ['website', 'website.show_principal_section', '1', 'boolean', true],
            ['social', 'social.facebook_url', 'https://facebook.com/barnomalamodelschool', 'string', true],
            ['social', 'social.youtube_url', 'https://youtube.com/@barnomalamodelschool', 'string', true],
            ['social', 'social.whatsapp_url', 'https://wa.me/8801717728779', 'string', true],
            ['social', 'social.instagram_url', 'https://instagram.com/barnomalamodelschool', 'string', true],
            ['social', 'social.twitter_url', 'https://x.com/barnomalaschool', 'string', true],

            // Academic & Identifier Policies
            ['academic', 'academic.current_session_id', null, 'integer', true],
            ['identifiers', 'identifiers.student_id_prefix', 'BMS', 'string', false],
            ['identifiers', 'identifiers.student_id_digits', '4', 'integer', false],
            ['identifiers', 'identifiers.student_id_format', '{PREFIX}-{YEAR}-{SEQ}', 'string', false],
            ['identifiers', 'identifiers.admission_roll_format', 'ADM-{YEAR}-{SEQ}', 'string', false],
            ['identifiers', 'identifiers.class_roll_policy', 'auto_sequential', 'string', false],

            // Finance & Cash Accounting (Manual Only)
            ['finance', 'finance.currency_symbol', '৳', 'string', true],
            ['finance', 'finance.currency_code', 'BDT', 'string', true],
            ['finance', 'finance.decimal_places', '2', 'integer', false],
            ['finance', 'finance.display_decimals', '1', 'boolean', true],
            ['finance', 'finance.invoice_prefix', 'INV', 'string', false],
            ['finance', 'finance.receipt_prefix', 'RCP', 'string', false],
            ['finance', 'finance.cash_office_instructions_bn', 'বর্ণমালা মডেল স্কুল অফিস কক্ষে নগদ ফি পরিশোধ করে অফিসিয়াল রশিদ সংগ্রহ করুন।', 'text', true],
            ['finance', 'finance.cash_office_instructions_en', 'Pay cash at the school accounts office and collect your printed receipt.', 'text', true],

            // Localization
            ['localization', 'localization.timezone', 'Asia/Dhaka', 'string', true],
            ['localization', 'localization.default_public_locale', 'bn', 'string', true],
            ['localization', 'localization.default_portal_locale', 'bn', 'string', true],

            // Results & Grading Defaults
            ['results', 'results.public_search_keys', json_encode(['student_id', 'exam_roll']), 'json', true],
            ['results', 'results.show_merit_position', '1', 'boolean', true],
            ['results', 'results.default_grading_scale_id', null, 'integer', false],
            ['results', 'results.absent_treated_as_zero', '0', 'boolean', false],

            // PDF Branding
            ['pdf', 'pdf.header_subtitle_bn', 'স্থাপিত: ২০২৬ খ্রি. | পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম | মোবাইল: ০১৭১৭-৭২৮৭৭৯', 'string', true],
            ['pdf', 'pdf.footer_note_bn', 'এটি বর্ণমালা মডেল স্কুল সিস্টেম কর্তৃক উৎপন্ন অফিসিয়াল নথি।', 'string', false],

            // Portals & Public Feature Toggles
            ['portals', 'portals.student_portal_enabled', '1', 'boolean', true],
            ['portals', 'portals.parent_portal_enabled', '1', 'boolean', true],
            ['portals', 'portals.teacher_portal_enabled', '1', 'boolean', true],
            ['portals', 'portals.public_admission_enabled', '1', 'boolean', true],
            ['portals', 'portals.public_result_search_enabled', '1', 'boolean', true],

            // Security & Password Policy
            ['security', 'security.password_min_length', '8', 'integer', false],
            ['security', 'security.require_password_mixed_case', '0', 'boolean', false],
            ['security', 'security.require_password_numbers', '0', 'boolean', false],
            ['security', 'security.login_max_attempts', '5', 'integer', false],

            // Admission Form Configuration
            ['admissions', 'admissions.form_fields', json_encode([
                'student_name_bn' => ['enabled' => true, 'required' => true],
                'student_name_en' => ['enabled' => true, 'required' => false],
                'birth_registration_no' => ['enabled' => true, 'required' => false],
                'date_of_birth' => ['enabled' => true, 'required' => true],
                'gender' => ['enabled' => true, 'required' => false],
                'father_details' => ['enabled' => true, 'required' => false],
                'mother_details' => ['enabled' => true, 'required' => false],
                'guardian_name' => ['enabled' => true, 'required' => true],
                'guardian_relationship' => ['enabled' => true, 'required' => true],
                'guardian_phone' => ['enabled' => true, 'required' => true],
                'guardian_email' => ['enabled' => true, 'required' => false],
                'address' => ['enabled' => true, 'required' => true],
                'previous_school' => ['enabled' => true, 'required' => false],
                'previous_result' => ['enabled' => true, 'required' => false],
                'tc_details' => ['enabled' => true, 'required' => false],
                'photo' => ['enabled' => true, 'required' => false],
                'documents' => ['enabled' => true, 'required' => false],
            ]), 'json', true],

            // Notification Preferences
            ['notifications', 'notifications.preferences', json_encode([
                'in_app_notices' => true,
                'portal_fee_alerts' => true,
                'portal_result_alerts' => true,
            ]), 'json', false],

            // Library Fine Configuration
            ['library', 'library.daily_fine_bdt', '0', 'integer', false],
        ];

        foreach ($defaults as [$group, $key, $value, $type, $isPublic]) {
            SchoolSetting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'group' => $group,
                    'value' => $value,
                    'type' => $type,
                    'is_public' => $isPublic,
                ]
            );
        }
    }
}
