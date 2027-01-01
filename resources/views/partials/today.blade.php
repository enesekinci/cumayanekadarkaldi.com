@if($day)
<div class="times-grid" aria-label="{{ __('messages.today_times', ['city' => $city]) }}">
    @foreach(['imsak', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $name)
        <div @class(['active' => ($period['next'] ?? null) === $name])>{{ __('messages.' . $name) }}<strong>{{ $day[$name] }}</strong></div>
    @endforeach
</div>
@endif
