@extends('layouts.app')

@use('App\Support\SitePages')

@section('title', __('messages.home_title') . ' | ' . __('messages.site_title'))
@section('meta_description', __('messages.home_description'))

@section('content')
<div class="card">
    @if($friday)
        <span class="friday-badge">{{ __('messages.today_is_friday') }}</span>
        <h1 style="font-size: 1.5rem;">{{ __('messages.friday_prayer_time_for', ['city' => $city]) }}</h1>
        <div class="time-display">{{ $friday->format('H:i') }}</div>
        @include('partials.countdown', ['target' => $friday])
        <div class="countdown-label">{{ __('messages.until_friday') }}</div>
    @elseif($period)
        <h1 style="font-size: 1.5rem;">{{ __('messages.namaz_h1', ['city' => $city]) }}</h1>
        @include('partials.period')
    @else
        <h1 style="font-size: 1.5rem;">{{ __('messages.namaz_h1', ['city' => $city]) }}</h1>
        <p style="color: #dc2626; margin-top: 1rem;">{{ __('messages.times_unavailable') }}</p>
    @endif

    @include('partials.today', ['day' => $days[0] ?? null])

    <form class="city-form" action="{{ SitePages::home() }}" method="GET">
        <select name="city" required aria-label="{{ __('messages.select_city') }}">
            @foreach($cities as $slug => $name)
                <option value="{{ $slug }}" @selected($normalizedCity === $slug)>{{ $name }}</option>
            @endforeach
        </select>
        <button type="submit">{{ __('messages.show') }}</button>
    </form>
    <button type="button" class="copy-btn" id="locate" hidden>{{ __('messages.use_my_location') }}</button>
    <p id="locateStatus" role="status" style="color: #5c706e; margin-top: 0.5rem;"></p>
</div>

@if($holyDay && app()->getLocale() === 'tr')
<div class="card">
    <p style="color: #5c706e;">{{ __('messages.next_holy_day') }}</p>
    <p style="font-size: 1.25rem; font-weight: 600;">{{ $holyDay['name'] }}</p>
    <p>{{ $holyDay['carbon']->locale('tr')->translatedFormat('j F l') }}, {{ trans_choice('messages.days_left', $holyDay['days_left']) }}</p>
    <p><a href="/dini-gunler" style="color: var(--primary);">{{ __('messages.menu_holy_days') }}</a></p>
</div>
@endif

@include('partials.city-links', ['type' => null])

<div class="card">
    <h2 style="font-size: 1.25rem;">{{ __('messages.hub_namaz_h1') }}</h2>
    @include('partials.cities', ['type' => 'namaz'])
</div>
@endsection

@push('scripts')
<script>
(function() {
    if (!navigator.geolocation) return;

    const points = @json($cityPoints);
    const currentCity = @json($normalizedCity);
    const maxDistance = @json($maxDistance);
    const button = document.getElementById('locate');
    const status = document.getElementById('locateStatus');

    // Konum tarayıcıdan çıkmaz; yalnızca bulunan il sunucuya gider.
    function nearestCity(lat, lng) {
        let nearest = null;
        let shortest = maxDistance;
        for (const [city, cityPoints] of Object.entries(points)) {
            for (const [pLat, pLng] of cityPoints) {
                const x = (pLng - lng) * Math.cos((pLat + lat) / 2 * Math.PI / 180);
                const distance = 111.2 * Math.hypot(x, pLat - lat);
                if (distance < shortest) {
                    shortest = distance;
                    nearest = city;
                }
            }
        }
        return nearest;
    }

    function locate(silent) {
        if (!silent) status.textContent = @json(__('messages.locating'));
        navigator.geolocation.getCurrentPosition(function(position) {
            const city = nearestCity(position.coords.latitude, position.coords.longitude);
            if (!city) {
                status.textContent = silent ? '' : @json(__('messages.location_outside'));
            } else if (silent && city === currentCity) {
                status.textContent = '';
            } else {
                window.location.replace(window.location.pathname + '?city=' + city);
            }
        }, function() {
            if (!silent) status.textContent = @json(__('messages.location_failed'));
        }, { timeout: 10000, maximumAge: 600000 });
    }

    button.hidden = false;
    button.addEventListener('click', function() { locate(false); });

    if (@json($autoLocate)) locate(true);
})();
</script>
@endpush
