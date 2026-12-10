<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: notosansbengali, sans-serif; font-size: 10px; color: #1e293b; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #1e3a9a; padding-bottom: 6px; }
        .school-name { font-size: 16px; font-weight: bold; color: #0f1d4e; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: center; vertical-align: middle; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $schoolNameBn }} ({{ $schoolNameEn }})</p>
        <p style="margin: 4px 0 0;">
            <strong>{{ $routine->title }}</strong> &mdash;
            {{ $routine->schoolClass->name_bn ?: $routine->schoolClass->name }}
            {{ $routine->section ? '('.($routine->section->name_bn ?: $routine->section->name).')' : '' }}
            ({{ $routine->academicSession->name }})
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Day / Period</th>
                @foreach ($periods as $period)
                    <th>
                        {{ $period->name_bn ?: $period->name }}<br>
                        <small>{{ substr($period->start_time, 0, 5) }} - {{ substr($period->end_time, 0, 5) }}</small>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($days as $day)
                <tr>
                    <th>{{ $day->name_bn ?: $day->name }}</th>
                    @foreach ($periods as $period)
                        @php
                            $slot = $routine->entries->first(fn ($e) => $e->school_day_id === $day->id && $e->routine_period_id === $period->id);
                        @endphp
                        <td>
                            @if ($period->is_break)
                                <em>Break / টিফিন</em>
                            @elseif ($slot)
                                <strong>{{ $slot->subject?->name_bn ?: $slot->subject?->name }}</strong><br>
                                <small>{{ $slot->teacher?->name_bn ?: $slot->teacher?->name }}</small>
                                @if ($slot->room_number)
                                    <br><small>Room: {{ $slot->room_number }}</small>
                                @endif
                            @else
                                &mdash;
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
