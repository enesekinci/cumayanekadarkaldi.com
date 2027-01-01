@if($districts)
<div class="card">
    <h2 style="font-size: 1.25rem;">{{ $province ?? $city }} ilçeleri namaz vakitleri</h2>
    <div class="cities-grid">
        @foreach($districts as $key => $name)
            @continue($key === ($districtKey ?? null))
            <a href="{{ \App\Support\SitePages::city('namaz', $key, 'tr') }}">{{ $name }}</a>
        @endforeach
    </div>
</div>
@endif
