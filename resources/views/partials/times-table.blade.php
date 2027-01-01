@if($rows)
<div class="card">
    <h2 style="font-size: 1.25rem; margin-bottom: 1rem;">{{ $heading }}</h2>
    <div style="overflow-x: auto;">
        <table class="prayer-table">
            <thead>
                <tr>
                    <th>{{ __('messages.date') }}</th>
                    @foreach(['imsak', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $name)
                        <th>{{ __('messages.' . $name) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr @class(['highlight' => $row['date'] === \Carbon\Carbon::today('Europe/Istanbul')->toDateString()])>
                        <td>{{ \Carbon\Carbon::parse($row['date'])->locale(app()->getLocale())->translatedFormat('j M') }} {{ $row['day_name'] }}</td>
                        @foreach(['imsak', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $name)
                            <td>{{ $row[$name] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
