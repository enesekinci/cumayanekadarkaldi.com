@use('App\Services\CityLocator')
<form class="city-picker" id="cityPicker" action="{{ $pickerAction }}" method="GET">
    <select name="city" required aria-label="{{ __('messages.select_city') }}">
        @foreach($cities as $slug => $name)
            <option value="{{ $slug }}" @selected($normalizedCity === $slug)>{{ $name }}</option>
        @endforeach
    </select>
    <noscript><button type="submit">{{ __('messages.show') }}</button></noscript>
    <button type="button" id="locate" hidden>{{ __('messages.use_my_location') }}</button>
</form>
<p class="city-picker-status" id="locateStatus" role="status"></p>

@push('scripts')
<script>
(function() {
    const form = document.getElementById('cityPicker');
    form.elements.city.addEventListener('change', function() { form.submit(); });

    if (!navigator.geolocation) return;

    const points = @json(app(CityLocator::class)->points());
    const currentCity = @json($normalizedCity);
    const maxDistance = @json(CityLocator::MAX_DISTANCE_KM);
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
                window.location.replace(form.action + '?city=' + city);
            }
        }, function() {
            if (!silent) status.textContent = @json(__('messages.location_failed'));
        }, { timeout: 10000, maximumAge: 600000 });
    }

    button.hidden = false;
    button.addEventListener('click', function() { locate(false); });

    // Sekmeler arasında gezerken konum izni tekrar tekrar sorulmasın.
    function firstAsk() {
        try {
            if (sessionStorage.getItem('locationAsked')) return false;
            sessionStorage.setItem('locationAsked', '1');
        } catch (e) {}
        return true;
    }

    if (@json($autoLocate ?? false) && firstAsk()) locate(true);
})();
</script>
@endpush
