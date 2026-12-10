<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 11px; color: #0f172a; }
        .banner { border: 1.5px solid #1e3a9a; background: #eef2ff; padding: 10px 14px; margin-bottom: 10px; }
        .banner-table { width: 100%; border-collapse: collapse; }
        .school-bn { font-size: 20px; font-weight: bold; color: #136e31; margin: 0; }
        .school-en { font-size: 13px; font-weight: bold; color: #1e3a9a; margin: 2px 0; }
        .form-pill { display: inline-block; border: 1.5px solid #1e3a9a; padding: 4px 18px; border-radius: 20px; font-size: 13px; font-weight: bold; color: #1e3a9a; background: #fff; }
        .photo-box { border: 1px solid #334155; width: 96px; height: 112px; text-align: center; vertical-align: middle; font-size: 10px; color: #475569; }
        .fields { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .fields td { padding: 3px 4px; vertical-align: top; }
        .label { font-weight: bold; width: 28%; }
        .line-val { border-bottom: 1px dotted #475569; }
        .section-heading { text-align: center; font-size: 14px; font-weight: bold; margin: 12px 0 6px; color: #1e3a9a; }
        .pledge { text-align: justify; line-height: 1.6; margin-bottom: 8px; }
        .sig-table { width: 100%; margin-top: 22px; }
    </style>
</head>
<body>
    <div class="banner">
        <table class="banner-table">
            <tr>
                <td style="width: 78px;">
                    @if(!empty($logoDataUri))
                        <img src="{{ $logoDataUri }}" style="width: 68px; height: 68px;" alt="Logo">
                    @endif
                </td>
                <td style="text-align: center;">
                    <div class="school-bn">{{ $schoolNameBn }}</div>
                    <div class="school-en">{{ $schoolNameEn }}</div>
                    <div style="font-size: 10px; color: #334155;">{{ $schoolAddress }} | মোবাইল: {{ $schoolPhone }}</div>
                </td>
                <td style="width: 60px;"></td>
            </tr>
        </table>
    </div>

    @php($extra = is_array($application->extra_data) ? $application->extra_data : [])

    <table style="width: 100%; margin-bottom: 8px;">
        <tr>
            <td style="vertical-align: top;"><strong>ফরম নং:</strong> {{ $application->application_no }}</td>
            <td style="text-align: center; vertical-align: top;"><span class="form-pill">ভর্তি ফরম</span></td>
            <td style="width: 100px; text-align: right;">
                <table class="photo-box" style="margin-left: auto;">
                    <tr>
                        <td>
                            @if(!empty($photoDataUri))
                                <img src="{{ $photoDataUri }}" style="width: 90px; height: 106px;" alt="Photo">
                            @else
                                ছবি
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="fields">
        <tr><td class="label">১। শিক্ষার্থীর নাম (বাংলায়):</td><td class="line-val" colspan="3">{{ $application->student_name_bn ?? '' }}</td></tr>
        <tr><td class="label">(ইংরেজি বড় অক্ষরে):</td><td class="line-val" colspan="3">{{ strtoupper($application->student_name) }}</td></tr>
        <tr><td class="label">জন্ম নিবন্ধন নাম্বার:</td><td class="line-val" colspan="3">{{ $extra['birth_registration_no'] ?? '' }}</td></tr>
        <tr><td class="label">২। ভর্তিচ্ছু শ্রেণি:</td><td class="line-val" colspan="3">{{ $application->requestedClass?->name_bn ?: $application->requestedClass?->name }} ({{ $application->academicSession?->name }})</td></tr>

        <tr><td class="label">৩। পিতার নাম (বাংলায়):</td><td class="line-val" colspan="3">{{ $extra['father_name_bn'] ?? '' }}</td></tr>
        <tr><td class="label">(ইংরেজি বড় অক্ষরে):</td><td class="line-val" colspan="3">{{ strtoupper((string) ($extra['father_name'] ?? '')) }}</td></tr>
        <tr>
            <td class="label">পেশা:</td><td class="line-val">{{ $extra['father_occupation'] ?? '' }}</td>
            <td class="label" style="width: 16%;">এনআইডি নং:</td><td class="line-val">{{ $extra['father_nid'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">মোবাইল নাম্বার:</td><td class="line-val">{{ $extra['father_phone'] ?? $application->guardian_phone }}</td>
            <td class="label">বিকল্প মোবাইল:</td><td class="line-val">{{ $extra['father_alt_phone'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">পূর্ণ ঠিকানা (পিতা):</td>
            <td class="line-val" colspan="3">
                গ্রাম: {{ $extra['father_village'] ?? '' }}, ডাকঘর: {{ $extra['father_post_office'] ?? '' }},
                উপজেলা: {{ $extra['father_upazila'] ?? '' }}, জেলা: {{ $extra['father_district'] ?? '' }}
                @if(empty($extra['father_village']) && $application->address) ({{ $application->address }}) @endif
            </td>
        </tr>

        <tr><td class="label">৪। মাতার নাম (বাংলায়):</td><td class="line-val" colspan="3">{{ $extra['mother_name_bn'] ?? '' }}</td></tr>
        <tr><td class="label">(ইংরেজি বড় অক্ষরে):</td><td class="line-val" colspan="3">{{ strtoupper((string) ($extra['mother_name'] ?? '')) }}</td></tr>
        <tr>
            <td class="label">পেশা:</td><td class="line-val">{{ $extra['mother_occupation'] ?? '' }}</td>
            <td class="label">এনআইডি নং:</td><td class="line-val">{{ $extra['mother_nid'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">মোবাইল নাম্বার:</td><td class="line-val">{{ $extra['mother_phone'] ?? '' }}</td>
            <td class="label">বিকল্প মোবাইল:</td><td class="line-val">{{ $extra['mother_alt_phone'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">পূর্ণ ঠিকানা (মাতা):</td>
            <td class="line-val" colspan="3">
                গ্রাম: {{ $extra['mother_village'] ?? '' }}, ডাকঘর: {{ $extra['mother_post_office'] ?? '' }},
                উপজেলা: {{ $extra['mother_upazila'] ?? '' }}, জেলা: {{ $extra['mother_district'] ?? '' }}
            </td>
        </tr>

        <tr><td class="label">৫। পূর্বে অধ্যয়নরত বিদ্যালয়:</td><td class="line-val" colspan="3">{{ $application->previous_school ?? '' }}</td></tr>
        <tr><td class="label">৬। জন্ম তারিখ:</td><td class="line-val" colspan="3">{{ $application->date_of_birth?->format('d-m-Y') ?? '' }}</td></tr>
        <tr><td class="label">৭। প্রাপ্ত বিভাগ/জিপিএ:</td><td class="line-val" colspan="3">{{ $extra['previous_result'] ?? '' }}</td></tr>
        <tr><td class="label">৮। টি.সি নং ও তারিখ:</td><td class="line-val" colspan="3">{{ $extra['tc_number_date'] ?? '' }}</td></tr>
    </table>

    <div class="section-heading">অঙ্গীকারনামা</div>
    <div class="pledge">
        আমি প্রতিজ্ঞা করিতেছি যে, উপরোক্ত তথ্যের ভিত্তিতে আমি অত্র বিদ্যালয়ের শিক্ষার্থী হিসেবে ভর্তি হলে প্রতিষ্ঠানের নিয়ম ও শৃঙ্খলা মানিয়া চলিতে বাধ্য থাকিব।
    </div>
    <div style="text-align: right; margin-bottom: 10px;">
        <strong>শিক্ষার্থীর স্বাক্ষর:</strong> {{ $extra['student_signature'] ?? '______________________' }}
    </div>

    <div class="pledge">
        আমার ছেলে/মেয়ে <strong>{{ $application->student_name_bn ?: $application->student_name }}</strong>-এর উপরোক্ত বিবরণ সমূহ সত্য। তাহাকে আপনার বিদ্যালয়ে ভর্তির সুযোগ দিলে সে বিদ্যালয়ের শৃঙ্খলা পরিপন্থী কোন কার্যকলাপ করিলে কর্তৃপক্ষ তাহার বিরুদ্ধে প্রয়োজনীয় আইনানুগ ব্যবস্থা গ্রহণ করিলে আমার কোন আপত্তি থাকিবে না।
    </div>
    <div style="text-align: right; margin-bottom: 10px;">
        <strong>অভিভাবকের স্বাক্ষর:</strong> {{ $extra['guardian_signature'] ?? $application->guardian_name }}
    </div>

    <div class="section-heading">অফিস আদেশ</div>
    <div class="pledge">
        উপরোল্লিখিত শিক্ষার্থীর আবেদনের প্রেক্ষিতে ভর্তি পরীক্ষা গ্রহণের মাধ্যমে ও তাহার অভিভাবকের অঙ্গীকারের ভিত্তিতে অত্র বিদ্যালয়ের
        <strong>{{ $application->status === 'approved' ? ($application->requestedClass?->name_bn ?: $application->requestedClass?->name) : '..................' }}</strong>
        শ্রেণিতে ভর্তির অনুমতি প্রদান করা হইল।
    </div>

    <table class="sig-table">
        <tr>
            <td style="width: 50%;">
                শ্রেণি শিক্ষক<br>
                {{ $schoolNameBn }}<br>
                পান্ডুল, উলিপুর, কুড়িগ্রাম।
            </td>
            <td style="width: 50%; text-align: right;">
                প্রধান শিক্ষক<br>
                {{ $schoolNameBn }}<br>
                পান্ডুল, উলিপুর, কুড়িগ্রাম।
            </td>
        </tr>
    </table>
</body>
</html>
