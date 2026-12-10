<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #1e3a9a; padding-bottom: 8px; margin-bottom: 14px; }
        .school-name { font-size: 18px; font-weight: bold; color: #0f1d4e; margin: 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 4px 6px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th, .items-table td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .items-table th { background-color: #f1f5f9; text-align: left; font-weight: bold; }
        .num { text-align: right; }
        .summary { width: 45%; margin-left: auto; border-collapse: collapse; }
        .summary td { padding: 4px 8px; border-bottom: 1px solid #e2e8f0; }
        .total-row { font-weight: bold; font-size: 12px; background-color: #eef2ff; }
        .instructions { margin-top: 18px; padding: 8px 10px; border: 1px dashed #94a3b8; background: #f8fafc; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $schoolNameBn }} ({{ $schoolNameEn }})</p>
        <div>{{ $schoolAddress }} | Phone: {{ $schoolPhone }}</div>
        <h3 style="margin: 6px 0 0;">ফি ইনভয়েস / Fee Invoice</h3>
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Invoice No:</strong> {{ $invoice->invoice_number }}</td>
            <td><strong>Issue Date:</strong> {{ $invoice->issue_date?->format('d M Y') }}</td>
            <td><strong>Status:</strong> {{ strtoupper($invoice->status) }}</td>
        </tr>
        <tr>
            <td><strong>Student:</strong> {{ $invoice->student->name_bn ?: $invoice->student->name }}</td>
            <td><strong>Student ID:</strong> {{ $invoice->student->student_id_code }}</td>
            <td><strong>Due Date:</strong> {{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>#</th>
                <th>বিবরণ / Fee Description</th>
                <th class="num">মূল ফি (৳)</th>
                <th class="num">ছাড় (৳)</th>
                <th class="num">প্রদেয় (৳)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ number_format((float) $item->base_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $item->payable_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal / মোট ফি:</td>
            <td class="num">৳ {{ number_format((float) $invoice->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td>Discount / মোট ছাড়:</td>
            <td class="num">- ৳ {{ number_format((float) $invoice->discount_total, 2) }}</td>
        </tr>
        <tr class="total-row">
            <td>Total Payable / প্রদেয়:</td>
            <td class="num">৳ {{ number_format((float) $invoice->total_payable, 2) }}</td>
        </tr>
        <tr>
            <td>Paid / পরিশোধিত:</td>
            <td class="num">৳ {{ number_format((float) $invoice->amount_paid, 2) }}</td>
        </tr>
        <tr class="total-row">
            <td>Balance Due / বকেয়া:</td>
            <td class="num">৳ {{ number_format((float) $invoice->balance_due, 2) }}</td>
        </tr>
    </table>

    <div class="instructions">
        <strong>Payment Instructions:</strong> {{ $cashInstructions }}
    </div>
</body>
</html>
