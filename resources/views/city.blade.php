@extends('layouts.app')

@section('title', $fridayTime 
    ? $city . ' ' . __('messages.friday_prayer_time') . ': ' . $fridayTime . ' | ' . __('messages.site_title')
    : $city . ' ' . __('messages.friday_prayer_time') . ' | ' . __('messages.site_title'))

@section('meta_description', $fridayTime 
    ? __('messages.today_friday_time_is', ['city' => $city, 'time' => $fridayTime])
    : __('messages.friday_prayer_time_for', ['city' => $city]))

@push('schema')
@if($fridayTime && $schemaDate)
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Event",
  "name": "{{ $city }} {{ __('messages.friday_prayer') }}",
  "startDate": "{{ $schemaDate }}",
  "eventStatus": "https://schema.org/EventScheduled",
  "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
  "location": {
    "@type": "Place",
    "name": "{{ $city }}",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "{{ $city }}",
      "addressCountry": "TR"
    }
  }
}
</script>
@endif
@endpush

@section('content')
@php
    $suffix = app()->getLocale() === 'en' ? '-friday-time' : '-cuma-saati';
    $widgetUrl = app()->getLocale() === 'en' ? url('/en/widget/' . $normalizedCity) : url('/widget/' . $normalizedCity);
@endphp

<div class="card">
    <h1 style="font-size: 1.75rem; margin-bottom: 0.5rem; color: var(--primary-dark);">
        {{ __('messages.friday_prayer_time_for', ['city' => $city]) }}: {{ $fridayTime ?: '---' }}
    </h1>
    
    <p style="font-size: 1.125rem; color: #374151; margin-bottom: 1.5rem;">
        {{ __('messages.today_friday_time_is', ['city' => $city, 'time' => $fridayTime ?: '---']) }}
    </p>
    
    @if($fridayTime)
        <div class="time-display">{{ $fridayTime }}</div>
        <div class="time-label">{{ __('messages.prayer_time_for', ['city' => $city]) }}</div>
        
        @include('partials.countdown', ['target' => $nextFriday, 'done' => __('messages.friday_time_arrived')])
        <div class="countdown-label">{{ __('messages.time_remaining_for', ['city' => $city]) }}</div>
    @else
        <p style="color: #dc2626; margin-top: 1rem;">{{ __('messages.unable_to_fetch') }}</p>
    @endif
    
    <form class="city-form" action="{{ app()->getLocale() === 'en' ? url('/en') : url('/') }}" method="GET">
        <select name="city" required>
            <option value="">{{ __('messages.select_other_city') }}</option>
            @foreach($cities as $slug => $name)
                <option value="{{ $slug }}" {{ $normalizedCity === $slug ? 'selected' : '' }}>
                    {{ $name }}
                </option>
            @endforeach
        </select>
        <button type="submit">{{ __('messages.show') }}</button>
    </form>
</div>

@include('partials.times-table', ['heading' => __('messages.weekly_prayer_times'), 'rows' => $weeklyTimes])

@include('partials.city-links')

<div class="card">
    <h2 style="font-size: 1.25rem; margin-bottom: 1rem;">{{ __('messages.widget_title', ['city' => $city]) }}</h2>
    <div class="widget-preview">
        <iframe src="{{ $widgetUrl }}" width="100%" height="120" style="border:none; border-radius:0.5rem;"></iframe>
    </div>
    <textarea class="embed-code" rows="3" readonly id="embedCode">&lt;iframe src=&quot;{{ $widgetUrl }}&quot; width=&quot;100%&quot; height=&quot;120&quot; style=&quot;border:none; border-radius:0.5rem;&quot;&gt;&lt;/iframe&gt;</textarea>
    <button class="copy-btn" onclick="copyEmbed()">{{ __('messages.copy') }}</button>
</div>

<div class="card">
    <h2 style="font-size: 1.25rem; margin-bottom: 1rem;">{{ __('messages.about_city', ['city' => $city]) }}</h2>
    <p style="color: #5c706e; text-align: left;">
        {{ __('messages.city_description', ['city' => $city, 'time' => $fridayTime ?: '---']) }}
    </p>
</div>

<div class="card">
    <h2 style="font-size: 1.25rem; margin-bottom: 1rem;">{{ __('messages.popular_cities') }}</h2>
    <div class="cities-grid">
        @php
        $popular = [
            'istanbul' => 'İstanbul', 'ankara' => 'Ankara', 'izmir' => 'İzmir', 'bursa' => 'Bursa',
            'antalya' => 'Antalya', 'konya' => 'Konya', 'adana' => 'Adana', 'gaziantep' => 'Gaziantep',
            'kocaeli' => 'Kocaeli', 'sakarya' => 'Sakarya', 'trabzon' => 'Trabzon', 'samsun' => 'Samsun',
            'mersin' => 'Mersin', 'eskisehir' => 'Eskişehir', 'diyarbakir' => 'Diyarbakır'
        ];
        @endphp
        @foreach($popular as $slug => $name)
            <a href="{{ app()->getLocale() === 'en' ? url('/en/' . $slug . $suffix) : url('/' . $slug . $suffix) }}">
                {{ $name }}
            </a>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyEmbed() {
    const ta = document.getElementById('embedCode');
    ta.select();
    navigator.clipboard.writeText(ta.value).then(function() {
        const btn = document.querySelector('.copy-btn');
        const original = btn.textContent;
        btn.textContent = @json(__('messages.copied'));
        setTimeout(function() { btn.textContent = original; }, 2000);
    });
}
</script>
@endpush
