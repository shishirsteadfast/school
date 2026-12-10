<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 9px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #1e3a9a; padding-bottom: 6px; margin-bottom: 10px; }
        .school-name { font-size: 16px; font-weight: bold; color: #0f1d4e; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        th { background: #f1f5f9; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $schoolNameBn }} ({{ $schoolNameEn }})</p>
        <p style="margin: 3px 0 0;"><strong>Tabulation Sheet:</strong> {{ $exam->name_bn ?: $exam->name }} &mdash; {{ $exam->schoolClass->name }} ({{ $exam->academicSession->name }})</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Merit</th>
                <th>Student ID</th>
                <th>Roll</th>
                <th>Student Name</th>
                @foreach ($exam->subjects as $es)
                    <th class="num">{{ $es->subject->code }}</th>
                @endforeach
                <th class="num">Total</th>
                <th class="num">GPA</th>
                <th>Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($results as $res)
                <tr>
                    <td>{{ $res->merit_position ?? '—' }}</td>
                    <td>{{ $res->student->student_id_code }}</td>
                    <td>{{ $res->exam_roll ?? '—' }}</td>
                    <td>{{ $res->student->name_bn ?: $res->student->name }}</td>
                    @foreach ($exam->subjects as $es)
                        @php $sr = $res->subjectResults->firstWhere('exam_subject_id', $es->id); @endphp
                        <td class="num">{{ $sr ? ($sr->is_absent ? 'ABS' : number_format((float) $sr->marks_obtained, 0)) : '—' }}</td>
                    @endforeach
                    <td class="num"><strong>{{ number_format((float) $res->total_marks_obtained, 2) }}</strong></td>
                    <td class="num"><strong>{{ number_format((float) $res->gpa, 2) }}</strong></td>
                    <td>{{ $res->letter_grade }}</td>
                    <td>{{ strtoupper($res->result_status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
