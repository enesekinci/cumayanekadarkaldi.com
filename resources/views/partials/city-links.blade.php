<div class="card">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">{{ __('messages.see_also', ['city' => $city]) }}</h2>
    @foreach(array_keys(\App\Support\SitePages::CITY_SUFFIXES) as $linkType)
        @continue($linkType === $type)
        <p><a href="{{ \App\Support\SitePages::city($linkType, $normalizedCity) }}" style="color: var(--primary);">{{ __("messages.link_{$linkType}", ['city' => $city]) }}</a></p>
    @endforeach
</div>
