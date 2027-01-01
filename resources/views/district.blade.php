@extends('layouts.app')

@use('App\Support\SitePages')

@section('title', "{$city} Namaz Vakitleri, İftar ve Cuma Saati ({$province}) | " . __('messages.site_title'))
@section('meta_description', $weeklyTimes
    ? "{$province} {$city} namaz vakitleri bugün: öğle {$weeklyTimes[0]['dhuhr']}, ikindi {$weeklyTimes[0]['asr']}, akşam ve iftar {$weeklyTimes[0]['maghrib']}. Geri sayım ve 30 günlük Diyanet vakitleri."
    : "{$province} {$city} namaz vakitleri")

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Namaz Vakitleri', 'item' => SitePages::absolute(SitePages::hub('namaz', 'tr'))],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $province, 'item' => SitePages::absolute(SitePages::city('namaz', $normalizedCity, 'tr'))],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $city],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endpush

@section('content')
<div class="card">
    <p><a href="{{ SitePages::city('namaz', $normalizedCity, 'tr') }}" style="color: var(--primary);">{{ $province }}</a></p>
    <h1 style="font-size: 1.75rem; color: var(--primary-dark);">{{ __('messages.namaz_h1', ['city' => $city]) }}</h1>
    @if($period)
        @include('partials.period')
    @else
        <p style="color: #dc2626; margin-top: 1rem;">{{ __('messages.times_unavailable') }}</p>
    @endif
    @include('partials.today', ['day' => $weeklyTimes[0] ?? null])
</div>

@if($weeklyTimes)
<div class="card">
    <h2 style="font-size: 1.25rem;">{{ $city }} iftar ve cuma saati</h2>
    <p>Bugün iftar (akşam ezanı): <strong>{{ $weeklyTimes[0]['maghrib'] }}</strong>, imsak: <strong>{{ $weeklyTimes[0]['imsak'] }}</strong></p>
    @if($nextFriday)
        <p>{{ $nextFriday->locale('tr')->translatedFormat('j F') }} cuma namazı: <strong>{{ $nextFriday->format('H:i') }}</strong></p>
    @endif
    @if($maghribDiff !== null)
        <p>{{ $maghribDiff === 0
            ? "Akşam ezanı bugün {$province} merkezle aynı dakikada okunuyor."
            : 'Akşam ezanı bugün ' . $province . ' merkezden ' . abs($maghribDiff) . ' dakika ' . ($maghribDiff > 0 ? 'sonra' : 'önce') . ' okunuyor.' }}</p>
    @endif
</div>
@endif

@include('partials.times-table', ['heading' => __('messages.next_30_days'), 'rows' => $weeklyTimes])
@include('partials.districts')
@endsection
