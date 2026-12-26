<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document['title'] }}</title>
    <style>
        @page { margin: 36px 40px 48px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.45; color: #1f2937; }
        .head { background: #0f766e; color: #fff; padding: 16px 18px; border-radius: 6px; }
        .head h1 { font-size: 20px; line-height: 1.2; margin: 0 0 4px; }
        h2 { font-size: 13px; color: #0f766e; margin: 20px 0 8px; border-bottom: 1px solid #99f6e4; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 6px; vertical-align: top; border-bottom: 1px solid #e5e7eb; }
        .muted { color: #6b7280; }
        .day { margin-top: 12px; }
        .day-title { background: #f0fdfa; border-left: 3px solid #14b8a6; padding: 5px 8px; font-weight: bold; font-size: 11px; page-break-after: avoid; }
        .day-title span { font-weight: normal; }
        tr { page-break-inside: avoid; }
        .time { width: 62px; white-space: nowrap; color: #0f766e; }
        .box { width: 8px; height: 8px; border: 1px solid #6b7280; margin-top: 5px; }
        .box.packed { background: #14b8a6; border-color: #14b8a6; }
        .packing td { border: 0; padding: 3px 4px; }
        .foot { position: fixed; bottom: -28px; left: 0; right: 0; font-size: 8px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="foot">Made with TripPilot &middot; {{ $document['generated_at'] }}</div>

    <div class="head">
        <h1>{{ $document['title'] }}</h1>
        {{ $document['dates'] }}<br>
        {{ $document['type'] }} &middot; {{ $document['travelers'] }} {{ Str::plural('traveler', $document['travelers']) }}
        @if ($document['distance_km'])
            &middot; {{ number_format($document['distance_km']) }} km
        @endif
    </div>

    @if ($document['summary'] !== '')
        <p>{{ $document['summary'] }}</p>
    @endif

    @if (count($document['route']) > 1)
        <h2>Route</h2>
        <table>
            @foreach ($document['route'] as $stop)
                <tr>
                    <td>{{ $stop['label'] }}</td>
                    <td class="muted">
                        @if ($stop['kind'] === 'origin')
                            Start
                        @elseif ($stop['kind'] === 'return')
                            Back home
                        @elseif ($stop['nights'])
                            {{ $stop['nights'] }} {{ Str::plural('night', $stop['nights']) }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($document['stops'] !== [])
        <h2>Planned stops</h2>
        <table>
            @foreach ($document['stops'] as $stop)
                <tr><td>{{ $stop }}</td></tr>
            @endforeach
        </table>
    @endif

    @if ($document['days'] !== [])
        <h2>Day by day</h2>
        @foreach ($document['days'] as $day)
            <div class="day">
                <div class="day-title">
                    Day {{ $day['number'] }}@if ($day['title'] !== ''): {{ $day['title'] }}@endif
                    <span class="muted">{{ collect([$day['date'], $day['city']])->filter()->implode(', ') }}</span>
                </div>
                <table>
                    @foreach ($day['activities'] as $activity)
                        <tr>
                            <td class="time">{{ $activity['time'] }}</td>
                            <td>
                                {{ $activity['title'] }}
                                @if ($activity['notes'] !== '')
                                    <br><span class="muted">{{ $activity['notes'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    @endif

    @if ($document['packing_list'] !== [])
        <h2>Packing list</h2>
        <table class="packing">
            @foreach (array_chunk($document['packing_list'], 2) as $pair)
                <tr>
                    @foreach ($pair as $item)
                        <td style="width: 12px"><div class="box {{ $item['is_packed'] ? 'packed' : '' }}"></div></td>
                        <td>{{ $item['label'] }}</td>
                    @endforeach
                    @if (count($pair) === 1)
                        <td></td><td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
