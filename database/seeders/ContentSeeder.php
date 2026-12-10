<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use App\Models\Notice;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Barnomala Model School',
                'title_bn' => 'বর্ণমালা মডেল স্কুল পরিচিতি',
                'body' => 'Established in 2026 in Pandul-Khochabari Road, Ulipur, Kurigram, Barnomala Model School provides quality, disciplined education in a calm and welcoming environment.',
                'body_bn' => '২০২৬ খ্রিস্টাব্দে পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রামে প্রতিষ্ঠিত বর্ণমালা মডেল স্কুল সম্পূর্ণ নিরিবিলি ও মনোরম পরিবেশে দক্ষ শিক্ষকমণ্ডলীর মাধ্যমে মানসম্মত শিক্ষা প্রদান করছে।',
            ],
            [
                'slug' => 'history-mission',
                'title' => 'History, Mission & Vision',
                'title_bn' => 'ইতিহাস, লক্ষ্য ও উদ্দেশ্য',
                'body' => 'Our mission is to finish daily lessons inside the classroom following a structured plan, nurture weaker students with extra care, support underprivileged and talented learners, and host regular monthly guardian meetings.',
                'body_bn' => 'পাঠ পরিকল্পনা অনুযায়ী প্রতিদিনের পড়া ক্লাসেই শেষ করা, দুর্বল শিক্ষার্থীদের বিশেষ যত্ন নেওয়া, গরিব ও মেধাবী শিক্ষার্থীদের সহায়তা করা, আরবি শিক্ষা ও ৫ম শ্রেণির বৃত্তির বিশেষ কোচিংয়ের মাধ্যমে আদর্শ মানুষ গড়ে তোলাই আমাদের লক্ষ্য।',
            ],
            [
                'slug' => 'principal-message',
                'title' => "Director & Principal's Message",
                'title_bn' => 'পরিচালক ও প্রধান শিক্ষকের বাণী',
                'body' => 'Welcome to Barnomala Model School. Through strong management, dedicated teachers, monthly guardian assemblies, and structured classroom learning, we are committed to guaranteeing strong academic results for your child.',
                'body_bn' => 'বর্ণমালা মডেল স্কুলে আপনাকে স্বাগতম। শক্তিশালী পরিচালনা কমিটি, দক্ষ শিক্ষকমণ্ডলী, অভিভাবকদের সাথে মাসিক সমাবেশ এবং সুপরিকল্পিত পাঠদানের মাধ্যমে আমরা আপনার সন্তানের উজ্জ্বল ভবিষ্যৎ ও ভালো ফলাফলের নিশ্চয়তা প্রদান করি।',
            ],
            [
                'slug' => 'admission-info',
                'title' => 'Admission Information',
                'title_bn' => 'ভর্তি তথ্য ও নির্দেশিকা',
                'body' => 'Admissions are open for Nursery to Class 5. Guardians may apply online by completing the official admission form with student photo and birth registration details or contact 01717-728779.',
                'body_bn' => 'নার্সারি থেকে ৫ম শ্রেণি পর্যন্ত ভর্তি চলছে। অনলাইন ভর্তি ফরম পূরণ করে আবেদন করুন অথবা সরাসরি যোগাযোগ করুন: পরিচালক, বর্ণমালা মডেল স্কুল, পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম। মোবাইল: ০১৭১৭-৭২৮৭৭৯।',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'title_bn' => 'গোপনীয়তা নীতিমালা',
                'body' => 'Student and guardian contact details, academic records, and financial receipts are strictly protected and accessible only to authorized school personnel and verified guardians.',
                'body_bn' => 'শিক্ষার্থী ও অভিভাবকের ব্যক্তিগত তথ্য, ফলাফল এবং আর্থিক রশিদ সম্পূর্ণ নিরাপদে সংরক্ষিত থাকে এবং কেবল অনুমোদিত ব্যক্তি ও যাচাইকৃত অভিভাবকের জন্য প্রদর্শিত হয়।',
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms & Code of Conduct',
                'title_bn' => 'শর্তাবলি ও আচরণবিধি',
                'body' => 'Students and guardians are expected to follow academic calendars, attendance guidelines, and school discipline policies.',
                'body_bn' => 'বিদ্যালয়ের শিক্ষাবর্ষ পঞ্জিকা, উপস্থিতি বিধি এবং শৃঙ্খলা নীতিমালা অনুসরণ করা সকলের জন্য প্রযোজ্য।',
            ],
        ];

        foreach ($pages as $page) {
            CmsPage::query()->firstOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'title_bn' => $page['title_bn'],
                    'body' => $page['body'],
                    'body_bn' => $page['body_bn'],
                    'is_published' => true,
                ]
            );
        }

        Notice::query()->firstOrCreate(
            ['title' => 'Admissions Open (Nursery to Class 5) — 2026'],
            [
                'title_bn' => 'ভর্তি চলছে: নার্সারি থেকে ৫ম শ্রেণি পর্যন্ত (২০২৬)',
                'body' => 'Online and office admission applications are now open for Nursery to Class 5 at Barnomala Model School, Pandul-Khochabari Road, Ulipur, Kurigram. Contact: 01717-728779.',
                'body_bn' => 'বর্ণমালা মডেল স্কুলে (পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম) নার্সারি থেকে ৫ম শ্রেণি পর্যন্ত ভর্তি চলছে। অনলাইন ভর্তি ফরম পূরণ করুন অথবা ০১৭১৭-৭২৮৭৭৯ নম্বরে যোগাযোগ করুন।',
                'category' => 'admission',
                'audience' => 'all',
                'is_featured' => true,
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}
