<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #1e3a9a; padding-bottom: 8px; margin-bottom: 14px; }
        .school-name { font-size: 18px; font-weight: bold; color: #0f1d4e; margin: 0; }
        .cancelled { color: #b91c1c; font-weight: bold; border: 1px solid #b91c1c; padding: 3px 8px; display: inline-block; }
        .meta-table, .alloc-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 4px 6px; }
        .alloc-table th, .alloc-table td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .alloc-table th { background-color: #f1f5f9; text-align: left; }
        .num { text-align: right; }
        .amount-box { background: #eef2ff; border: 1px solid #136e31; padding: 8px 12px; font-size: 13px; font-weight: bold; text-align: right; }
        .footer { margin-top: 28px; width: 100%; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $schoolNameBn }} ({{ $schoolNameEn }})</p>
        <div>{{ $schoolAddress }} | Phone: {{ $schoolPhone }}</div>
        <h3 style="margin: 6px 0 0;">পেমেন্ট রশিদ / Payment Receipt</h3>
        @if ($receipt->status === 'cancelled')
            <p class="cancelled">CANCELLED / বাতিলকৃত ({{ $receipt->cancellation_reason }})</p>
        @endif
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Receipt No:</strong> {{ $receipt->receipt_number }}</td>
            <td><strong>Date:</strong> {{ $receipt->issued_at?->format('d M Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>Student:</strong> {{ $receipt->student->name_bn ?: $receipt->student->name }}</td>
            <td><strong>Student ID:</strong> {{ $receipt->student->student_id_code }}</td>
        </tr>
        <tr>
            <td><strong>Payer:</strong> {{ $receipt->payer_name }}</td>
            <td><strong>Method:</strong> {{ $receipt->payment->paymentMethod->name_bn ?: $receipt->payment->paymentMethod->name }}</td>
        </tr>
    </table>

    <table class="alloc-table">
        <thead>
            <tr>
                <th>Invoice No</th>
                <th class="num">Allocated Amount (৳)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->payment->allocations as $alloc)
                <tr>
                    <td>{{ $alloc->invoice->invoice_number }}</td>
                    <td class="num">{{ number_format((float) $alloc->allocated_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="amount-box">
        Total Paid / মোট পরিশোধিত: ৳ {{ number_format((float) $receipt->total_amount, 2) }}
    </div>

    <table class="footer">
        <tr>
            <td>Received By: {{ $receipt->issuedBy?->name ?? 'Office' }}</td>
            <td class="num">Authorized Signature</td>
        </tr>
    </table>
</body>
</html>
