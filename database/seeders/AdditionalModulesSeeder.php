<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\CertificateTemplate;
use Illuminate\Database\Seeder;

class AdditionalModulesSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'code' => 'TC',
                'name' => 'Transfer Certificate (TC)',
                'name_bn' => 'ছাড়পত্র / ট্রান্সফার সার্টিফিকেট',
                'body_template' => 'This is to certify that {{student_name}} (Student ID: {{student_id_code}}), child of {{father_name}} and {{mother_name}}, studied in {{class_name}} during session {{session_name}} at {{school_name}}. Date of Birth: {{date_of_birth}}. We wish them every success.',
                'body_template_bn' => 'এই মর্মে প্রত্যয়ন করা যাচ্ছে যে, {{student_name}} (আইডি: {{student_id_code}}), পিতা: {{father_name}}, মাতা: {{mother_name}}, {{school_name}}-এ {{session_name}} শিক্ষাবর্ষে {{class_name}} শ্রেণিতে অধ্যয়নরত ছিল। তার জন্ম তারিখ {{date_of_birth}}। আমরা তার সর্বাঙ্গীণ সাফল্য কামনা করি।',
            ],
            [
                'code' => 'TESTIMONIAL',
                'name' => 'Academic Testimonial',
                'name_bn' => 'প্রশংসাপত্র (টেস্টিমোনিয়াল)',
                'body_template' => 'This is to certify that {{student_name}} (ID: {{student_id_code}}), son/daughter of {{father_name}} and {{mother_name}}, was a regular student of {{class_name}} ({{session_name}}) at {{school_name}}. Their academic conduct has been praiseworthy.',
                'body_template_bn' => 'প্রত্যয়ন করা যাচ্ছে যে, {{student_name}} (আইডি: {{student_id_code}}), পিতা: {{father_name}}, মাতা: {{mother_name}}, {{school_name}}-এর {{class_name}} ({{session_name}})-এর নিয়মিত শিক্ষার্থী ছিল। তার আচরণ ও অধ্যবসায় প্রশংসনীয়।',
            ],
            [
                'code' => 'CHARACTER',
                'name' => 'Character Certificate',
                'name_bn' => 'চারিত্রিক সনদপত্র',
                'body_template' => 'To whom it may concern: {{student_name}} (ID: {{student_id_code}}), student of {{class_name}} at {{school_name}}, bears a good moral character and never took part in any activity subversive of school discipline.',
                'body_template_bn' => 'সংশ্লিষ্ট সকলকে জানানো যাচ্ছে যে, {{student_name}} (আইডি: {{student_id_code}}), {{school_name}}-এর {{class_name}} শ্রেণির শিক্ষার্থী, উত্তম নৈতিক চরিত্রের অধিকারী এবং বিদ্যালয়ের শৃঙ্খলাপরিপন্থী কোনো কাজে জড়িত ছিল না।',
            ],
            [
                'code' => 'COMPLETION',
                'name' => 'Course / Class Completion Certificate',
                'name_bn' => 'অধ্যয়ন সমাপনী সনদ',
                'body_template' => 'Awarded to {{student_name}} (ID: {{student_id_code}}) for successfully completing {{class_name}} in academic session {{session_name}} at {{school_name}}.',
                'body_template_bn' => '{{school_name}}-এ {{session_name}} শিক্ষাবর্ষে {{class_name}} সফলভাবে সমাপ্ত করার স্বীকৃতিস্বরূপ {{student_name}} (আইডি: {{student_id_code}})-কে এই সমাপনী সনদ প্রদান করা হলো।',
            ],
        ];

        foreach ($templates as $tpl) {
            CertificateTemplate::query()->firstOrCreate(
                ['code' => $tpl['code']],
                [
                    'name' => $tpl['name'],
                    'name_bn' => $tpl['name_bn'],
                    'body_template' => $tpl['body_template'],
                    'body_template_bn' => $tpl['body_template_bn'],
                    'is_active' => true,
                ]
            );
        }

        $books = [
            ['LIB-001', 'Bangla Shahitto Somogro', 'বাংলা সাহিত্য সমগ্র', 'Dr. Muhammad Shahidullah', 'Literature', 10],
            ['LIB-002', 'Elementary Mathematics Reference', 'প্রাথমিক গণিত সহায়িকা', 'NCTB Advisory Board', 'Mathematics', 8],
            ['LIB-003', 'Everyday Science Encyclopedia', 'দৈনন্দিন বিজ্ঞান বিশ্বকোষ', 'Dr. Abdullah Al-Muti', 'Science', 6],
        ];

        foreach ($books as [$code, $title, $titleBn, $author, $category, $copies]) {
            Book::query()->firstOrCreate(
                ['isbn_or_code' => $code],
                [
                    'title' => $title,
                    'title_bn' => $titleBn,
                    'author' => $author,
                    'category' => $category,
                    'shelf_location' => 'Rack-A1',
                    'total_copies' => $copies,
                    'available_copies' => $copies,
                    'is_active' => true,
                ]
            );
        }
    }
}
