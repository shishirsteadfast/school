<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #1e3a9a; padding-bottom: 8px; margin-bottom: 12px; }
        .school-name { font-size: 18px; font-weight: bold; color: #0f1d4e; margin: 0; }
        .meta, .marks { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 4px 6px; }
        .marks th, .marks td { border: 1px solid #cbd5e1; padding: 6px; }
        .marks th { background: #f1f5f9; text-align: left; }
        .num { text-align: right; }
        .summary { background: #eef2ff; border: 1px solid #136e31; padding: 8px 10px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $schoolNameBn }} ({{ $schoolNameEn }})</p>
        <div>{{ $schoolAddress }}</div>
        <h3 style="margin: 6px 0 0;">একাডেমিক ট্রান্সক্রিপ্ট / Academic Marksheet &mdash; {{ $exam->name_bn ?: $exam->name }}</h3>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Student:</strong> {{ $result->student->name_bn ?: $result->student->name }}</td>
            <td><strong>Student ID:</strong> {{ $result->student->student_id_code }}</td>
            <td><strong>Session:</strong> {{ $exam->academicSession->name }}</td>
        </tr>
        <tr>
            <td><strong>Class:</strong> {{ $exam->schoolClass->name_bn ?: $exam->schoolClass->name }}</td>
            <td><strong>Roll:</strong> {{ $result->exam_roll ?? 'N/A' }}</td>
            <td><strong>Merit Position:</strong> {{ $result->merit_position ?? 'N/A' }}</td>
        </tr>
    </table>

    <table class="marks">
        <thead>
            <tr>
                <th>Subject</th>
                <th class="num">Full Marks</th>
                <th class="num">Obtained</th>
                <th class="num">Grade</th>
                <th class="num">GPA</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($result->subjectResults as $sub)
                <tr>
                    <td>
                        {{ $sub->subject->name_bn ?: $sub->subject->name }}
                        @if ($sub->is_optional) <small>(Optional)</small> @endif
                    </td>
                    <td class="num">{{ number_format((float) $sub->full_marks, 2) }}</td>
                    <td class="num">{{ $sub->is_absent ? 'ABS' : number_format((float) $sub->marks_obtained, 2) }}</td>
                    <td class="num">{{ $sub->letter_grade }}</td>
                    <td class="num">{{ number_format((float) $sub->grade_point, 2) }}</td>
                    <td>{{ $sub->is_passed ? 'Passed' : 'Failed' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <strong>Total:</strong> {{ number_format((float) $result->total_marks_obtained, 2) }} / {{ number_format((float) $result->total_full_marks, 2) }}
        ({{ number_format((float) $result->percentage, 2) }}%) &nbsp;|&nbsp;
        <strong>GPA:</strong> {{ number_format((float) $result->gpa, 2) }} &nbsp;|&nbsp;
        <strong>Grade:</strong> {{ $result->letter_grade }} &nbsp;|&nbsp;
        <strong>Result:</strong> {{ strtoupper($result->result_status) }}
    </div>
</body>
</html>
