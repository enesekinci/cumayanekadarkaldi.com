@extends('layouts.app')

@section('title', $guide['title'] . ' | ' . __('messages.site_title'))
@section('meta_description', $guide['description'])

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Rehber', 'item' => \App\Support\SitePages::absolute('/rehber')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $guide['title']],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endpush

@section('content')
<div class="card text-card">
    <h1>{{ $guide['title'] }}</h1>
    @yield('guide')
    <p style="color: #5c706e; margin-top: 1.5rem;">Bilgiler Hanefi mezhebine göre özetlenmiştir. Özel durumunuz için il ya da ilçe müftülüğünüze veya Diyanet'in Alo 190 fetva hattına danışın.</p>
</div>
<div class="card text-card">
    <h2 style="margin-top: 0;">Diğer konular</h2>
    <ul>
        @foreach($guides as $otherSlug => $other)
            @continue($otherSlug === $slug)
            <li><a href="/rehber/{{ $otherSlug }}">{{ $other['title'] }}</a></li>
        @endforeach
    </ul>
</div>
@endsection
