<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: solaimanlipi, notosansbengali, sans-serif; font-size: 13px; color: #1e293b; }
        .border-box { border: 3px double #1e3a9a; padding: 28px; }
        .header { text-align: center; border-bottom: 1px solid #cbd5e1; padding-bottom: 14px; margin-bottom: 18px; }
        .school-bn { font-size: 20px; font-weight: bold; color: #0f1d4e; }
        .school-en { font-size: 14px; font-weight: bold; color: #334155; margin-top: 2px; }
        .title { display: inline-block; margin-top: 12px; padding: 6px 18px; background: #eef2ff; border: 1px solid #136e31; font-size: 15px; font-weight: bold; color: #1e3a9a; }
        .meta { width: 100%; margin-bottom: 18px; font-size: 12px; }
        .body-text { line-height: 1.8; text-align: justify; margin: 16px 0; font-size: 13px; }
        .cancelled { color: #b91c1c; font-weight: bold; text-align: center; border: 1px solid #fca5a5; padding: 6px; margin-bottom: 12px; }
        .signatures { width: 100%; margin-top: 48px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
<div class="border-box">
    <div class="header">
        <div class="school-bn">{{ $schoolNameBn }}</div>
        <div class="school-en">{{ $schoolNameEn }}</div>
        @if($schoolAddress)
            <div style="font-size: 11px; color: #475569; margin-top: 4px;">{{ $schoolAddress }}</div>
        @endif
        <div class="title">{{ $certificate->template->name_bn ?: $certificate->template->name }}</div>
    </div>

    @if($certificate->status === 'cancelled')
        <div class="cancelled">CANCELLED / বাতিল ({{ $certificate->cancellation_reason }})</div>
    @endif

    <table class="meta">
        <tr>
            <td><strong>Certificate No / সনদ নম্বর:</strong> {{ $certificate->certificate_number }}</td>
            <td style="text-align: right;"><strong>Issue Date / তারিখ:</strong> {{ $certificate->issue_date->format('d M Y') }}</td>
        </tr>
    </table>

    @if($certificate->rendered_body_bn)
        <div class="body-text">{{ $certificate->rendered_body_bn }}</div>
    @endif
    <div class="body-text">{{ $certificate->rendered_body }}</div>

    <table class="signatures">
        <tr>
            <td style="width: 50%; text-align: left;">Office Seal / কার্যালয়ের সিল</td>
            <td style="width: 50%; text-align: right;">
                <strong>Headmaster / Principal</strong><br>
                প্রধান শিক্ষক
            </td>
        </tr>
    </table>
</div>
</body>
</html>
