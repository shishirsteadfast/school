<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 6mm;
            background-color: #ffffff;
        }
        body {
            font-family: hindsiliguri, sans-serif;
            font-size: 11px;
            line-height: 1.42;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .form-sheet {
            border: 1.5px solid #111827;
            background-color: #ddf3fc;
        }
        .header-wrap {
            border-bottom: 1.5px solid #111827;
            background: linear-gradient(left, #d6effa, #f9e3f1, #e3eafc);
            padding: 10px 14px 8px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .school-bn {
            font-size: 32px;
            font-weight: bold;
            color: #00b820;
            line-height: 1.05;
            margin: 0;
        }
        .school-en {
            font-size: 20px;
            font-weight: bold;
            color: #111827;
            line-height: 1.15;
            margin: 2px 0;
        }
        .school-meta {
            font-size: 12.5px;
            color: #111827;
            margin: 0;
        }
        .body-wrap {
            padding: 10px 18px 16px;
        }
        .pill-box {
            border: 1.8px solid #111827;
            border-radius: 18px;
            background-color: #eef9fe;
            padding: 4px 22px;
            font-size: 14.5px;
            font-weight: bold;
            color: #111827;
            text-align: center;
        }
        .photo-box {
            width: 96px;
            border: 1.2px solid #111827;
            background-color: #edf9fe;
            border-collapse: collapse;
            margin-left: auto;
        }
        .photo-cell {
            width: 96px;
            height: 112px;
            text-align: center;
            vertical-align: middle;
            font-size: 12px;
            color: #111827;
            padding: 0;
        }
        .fields-table {
            width: 100%;
            border-collapse: collapse;
        }
        .fields-table td {
            padding: 3.5px 2px 2px;
            vertical-align: bottom;
        }
        .lbl {
            width: 205px;
            white-space: nowrap;
        }
        .lbl-indent {
            padding-left: 18px !important;
        }
        .colon {
            width: 14px;
            text-align: center;
        }
        .dotted-cell {
            border-bottom: 1px dotted #1e293b;
            padding-left: 6px !important;
            padding-right: 4px !important;
        }
        .sub-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .sub-grid td {
            padding: 0 2px 1px;
            vertical-align: bottom;
        }
        .sub-lbl {
            white-space: nowrap;
            padding-right: 4px !important;
        }
        .sub-val {
            border-bottom: 1px dotted #1e293b;
            padding-left: 4px !important;
        }
        .section-title {
            text-align: center;
            font-size: 16.5px;
            font-weight: bold;
            color: #111827;
            margin: 12px 0 4px;
        }
        .pledge-text {
            text-align: justify;
            line-height: 1.55;
            margin: 0 0 6px;
        }
        .sig-row-right {
            text-align: right;
            margin: 6px 0 10px;
        }
        .sig-line {
            border-bottom: 1px dotted #334155;
            padding: 0 10px 1px;
            font-size: 10.5px;
        }
        .inline-fill {
            border-bottom: 1px dotted #1e293b;
            padding: 0 10px 1px;
            font-weight: bold;
        }
        .footer-sigs {
            width: 100%;
            border-collapse: collapse;
            margin-top: 32px;
        }
        .footer-sigs td {
            vertical-align: top;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="form-sheet">
        <div class="header-wrap">
            <table class="header-table">
                <tr>
                    <td style="width: 92px; vertical-align: middle;">
                        @if(!empty($logoDataUri))
                            <img src="{{ $logoDataUri }}" style="width: 82px; height: 82px;" alt="Logo">
                        @endif
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <div class="school-bn">{{ $schoolNameBn }}</div>
                        <div class="school-en">{{ $schoolNameEn }}</div>
                        <div class="school-meta">{{ $schoolAddress }}, মোবাইল : {{ $schoolPhone }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="body-wrap">
            <table class="fields-table">
                <tr>
                    <td class="lbl" style="vertical-align: top; padding-top: 2px;">
                        <span>ফরম নং :</span>
                        <strong>{{ $form['form_number'] !== '' ? $form['form_number'] : '....................' }}</strong>
                        @if(!empty($form['student_id_code']))
                            <div style="font-size: 9.5px; color: #334155; margin-top: 2px;">
                                শিক্ষার্থী আইডি : <strong>{{ $form['student_id_code'] }}</strong>
                            </div>
                        @endif
                    </td>
                    <td class="colon"></td>
                    <td style="vertical-align: top; text-align: left; padding-left: 16px; padding-bottom: 10px;">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td class="pill-box">ভর্তি ফরম</td>
                            </tr>
                        </table>
                    </td>
                    <td rowspan="4" style="width: 106px; text-align: right; vertical-align: top; padding-left: 10px;">
                        <table class="photo-box">
                            <tr>
                                <td class="photo-cell">
                                    @if(!empty($photoDataUri))
                                        <img src="{{ $photoDataUri }}" style="width: 92px; height: 108px;" alt="Student Photo">
                                    @else
                                        ছবি
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl">১। শিক্ষার্থীর নাম (বাংলায়)</td>
                    <td class="colon">:</td>
                    <td class="dotted-cell">{!! $form['student_name_bn'] !== '' ? e($form['student_name_bn']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">(ইংরেজি বড় অক্ষরে)</td>
                    <td class="colon">:</td>
                    <td class="dotted-cell">{!! $form['student_name'] !== '' ? e($form['student_name']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">জন্ম নিবন্ধন নাম্বার</td>
                    <td class="colon">:</td>
                    <td class="dotted-cell">{!! $form['birth_registration_no'] !== '' ? e($form['birth_registration_no']) : '&nbsp;' !!}</td>
                </tr>

                <tr>
                    <td class="lbl">২। কোন শ্রেণিতে ভর্তি হইতে ইচ্ছুক</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">
                        @if($form['class_name'] !== '')
                            {{ $form['class_name'] }}@if(!empty($form['session_name'])) ({{ $form['session_name'] }})@endif
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="lbl">৩। পিতার নাম (বাংলায়)</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['father_name_bn'] !== '' ? e($form['father_name_bn']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">(ইংরেজি বড় অক্ষরে)</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['father_name'] !== '' ? e($form['father_name']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">পেশা</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-val" style="width: 44%;">{!! $form['father_occupation'] !== '' ? e($form['father_occupation']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 18%; padding-left: 8px !important;">এনআইডি নং :</td>
                                <td class="sub-val" style="width: 38%;">{!! $form['father_nid'] !== '' ? e($form['father_nid']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">মোবাইল নাম্বার</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-val" style="width: 39%;">{!! $form['father_phone'] !== '' ? e($form['father_phone']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 26%; padding-left: 8px !important;">বিকল্প মোবাইল নাম্বার :</td>
                                <td class="sub-val" style="width: 35%;">{!! $form['father_alt_phone'] !== '' ? e($form['father_alt_phone']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">পূর্ণ ঠিকানা</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-lbl" style="width: 9%;">গ্রাম :</td>
                                <td class="sub-val" style="width: 41%;">{!! $form['father_village'] !== '' ? e($form['father_village']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 13%; padding-left: 8px !important;">ডাকঘর :</td>
                                <td class="sub-val" style="width: 37%;">{!! $form['father_post_office'] !== '' ? e($form['father_post_office']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl"></td>
                    <td class="colon"></td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-lbl" style="width: 14%;">উপজেলা :</td>
                                <td class="sub-val" style="width: 36%;">{!! $form['father_upazila'] !== '' ? e($form['father_upazila']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 10%; padding-left: 8px !important;">জেলা :</td>
                                <td class="sub-val" style="width: 40%;">{!! $form['father_district'] !== '' ? e($form['father_district']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td class="lbl">৪। মাতার নাম (বাংলায়)</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['mother_name_bn'] !== '' ? e($form['mother_name_bn']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">(ইংরেজি বড় অক্ষরে)</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['mother_name'] !== '' ? e($form['mother_name']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">পেশা</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-val" style="width: 44%;">{!! $form['mother_occupation'] !== '' ? e($form['mother_occupation']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 18%; padding-left: 8px !important;">এনআইডি নং :</td>
                                <td class="sub-val" style="width: 38%;">{!! $form['mother_nid'] !== '' ? e($form['mother_nid']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">মোবাইল নাম্বার</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-val" style="width: 39%;">{!! $form['mother_phone'] !== '' ? e($form['mother_phone']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 26%; padding-left: 8px !important;">বিকল্প মোবাইল নাম্বার :</td>
                                <td class="sub-val" style="width: 35%;">{!! $form['mother_alt_phone'] !== '' ? e($form['mother_alt_phone']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl lbl-indent">পূর্ণ ঠিকানা</td>
                    <td class="colon">:</td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-lbl" style="width: 9%;">গ্রাম :</td>
                                <td class="sub-val" style="width: 41%;">{!! $form['mother_village'] !== '' ? e($form['mother_village']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 13%; padding-left: 8px !important;">ডাকঘর :</td>
                                <td class="sub-val" style="width: 37%;">{!! $form['mother_post_office'] !== '' ? e($form['mother_post_office']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="lbl"></td>
                    <td class="colon"></td>
                    <td colspan="2">
                        <table class="sub-grid">
                            <tr>
                                <td class="sub-lbl" style="width: 14%;">উপজেলা :</td>
                                <td class="sub-val" style="width: 36%;">{!! $form['mother_upazila'] !== '' ? e($form['mother_upazila']) : '&nbsp;' !!}</td>
                                <td class="sub-lbl" style="width: 10%; padding-left: 8px !important;">জেলা :</td>
                                <td class="sub-val" style="width: 40%;">{!! $form['mother_district'] !== '' ? e($form['mother_district']) : '&nbsp;' !!}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td class="lbl">৫। পূর্বে অধ্যয়নরত বিদ্যালয়ের নাম</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['previous_school'] !== '' ? e($form['previous_school']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl">৬। জন্ম তারিখ</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['date_of_birth'] !== '' ? e($form['date_of_birth']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl">৭। প্রাপ্ত বিভাগ/জিপিএ</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['previous_result'] !== '' ? e($form['previous_result']) : '&nbsp;' !!}</td>
                </tr>
                <tr>
                    <td class="lbl">৮। টি.সি নং ও তারিখ</td>
                    <td class="colon">:</td>
                    <td colspan="2" class="dotted-cell">{!! $form['tc_number_date'] !== '' ? e($form['tc_number_date']) : '&nbsp;' !!}</td>
                </tr>
            </table>

            <div class="section-title">অঙ্গীকারনামা</div>

            <p class="pledge-text">
                আমি প্রতিজ্ঞা করিতেছি যে, উপরোক্ত তথ্যের ভিত্তিতে আমি অত্র বিদ্যালয়ের শিক্ষার্থী হিসেবে ভর্তি হলে প্রতিষ্ঠানের নিয়ম ও শৃঙ্খলা মানিয়া চলিতে বাধ্য থাকিব ।
            </p>
            <div class="sig-row-right">
                @if(!empty($form['student_signature']))
                    <span class="sig-line">{{ $form['student_signature'] }}</span><br>
                @endif
                <span>শিক্ষার্থীর স্বাক্ষর</span>
            </div>

            <p class="pledge-text">
                আমার ছেলে/মেয়ে
                <span class="inline-fill">{{ $form['pledge_student_name'] !== '' ? $form['pledge_student_name'] : '........................................' }}</span>
                এর উপরোক্ত বিবরণ সমূহ সত্য। তাহাকে আপনার বিদ্যালয়ে ভর্তির সুযোগ দিলে সে বিদ্যালয়ের শৃঙ্খলা পরিপন্থী কোন কার্যকলাপ করিলে কর্তৃপক্ষ তাহার বিরুদ্ধে প্রয়োজনীয় আইনানুগ ব্যবস্থা গ্রহণ করিলে আমার কোন আপত্তি থাকিবে না ।
            </p>
            <div class="sig-row-right">
                @if(!empty($form['guardian_signature']))
                    <span class="sig-line">{{ $form['guardian_signature'] }}</span><br>
                @endif
                <span>অভিভাবকের স্বাক্ষর</span>
            </div>

            <div class="section-title">অফিস আদেশ</div>

            <p class="pledge-text">
                উপরোল্লিখিত শিক্ষার্থীর আবেদনের প্রেক্ষিতে ভর্তি পরীক্ষা গ্রহণের মাধ্যমে ও তাহার অভিভাবকের অঙ্গীকারের ভিত্তিতে অত্র বিদ্যালয়ের
                <span class="inline-fill">{{ $form['office_order_class'] !== '' ? $form['office_order_class'] : '....................' }}</span>
                শ্রেণিতে ভর্তির অনুমতি প্রদান করা হইল ।
            </p>

            <table class="footer-sigs">
                <tr>
                    <td style="width: 50%; text-align: left;">
                        শ্রেণি শিক্ষক<br>
                        {{ $schoolNameBn }}<br>
                        {{ $schoolAddress }} ।
                    </td>
                    <td style="width: 50%; text-align: right;">
                        প্রধান শিক্ষক<br>
                        {{ $schoolNameBn }}<br>
                        {{ $schoolAddress }} ।
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>