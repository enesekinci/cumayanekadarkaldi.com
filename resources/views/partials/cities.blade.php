<div class="cities-grid">
    @foreach($cities as $slug => $name)
        <a href="{{ \App\Support\SitePages::city($type, $slug) }}">{{ $name }}</a>
    @endforeach
</div>
