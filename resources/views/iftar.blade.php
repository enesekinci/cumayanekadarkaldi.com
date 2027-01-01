@extends('layouts.app')

@section('title', $pageTitle ?? __('messages.iftar_title', ['city' => $city]) . ' | ' . __('messages.site_title'))
@section('meta_description', $pageDescription ?? ($weeklyTimes ? __('messages.iftar_description', ['city' => $city] + $weeklyTimes[0]) : __('messages.iftar_title', ['city' => $city])))

@section('content')
<div class="card">
    <h1 style="font-size: 1.75rem; color: var(--primary-dark);">{{ __('messages.iftar_h1', ['city' => $city]) }}</h1>
    @if($iftar)
        <div class="time-display">{{ $iftar->format('H:i') }}</div>
        @include('partials.countdown', ['target' => $iftar])
        <div class="countdown-label">{{ $isRamadan ? __('messages.until_iftar') : __('messages.until_maghrib') }}</div>
        <p class="time-label">{{ __('messages.sahur_today') }}: <strong>{{ $weeklyTimes[0]['imsak'] }}</strong></p>
    @else
        <p style="color: #dc2626; margin-top: 1rem;">{{ __('messages.times_unavailable') }}</p>
    @endif
    @if($ramadanStart && ! $isRamadan)
        <p style="margin-top: 1rem;">{{ __('messages.ramadan_starts', ['date' => $ramadanStart->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</p>
    @endif
</div>

@include('partials.times-table', $ramadanDays
    ? ['heading' => __('messages.ramadan_table', ['city' => $city]), 'rows' => $ramadanDays]
    : ['heading' => __('messages.next_30_days'), 'rows' => $weeklyTimes])
@include('partials.city-links')

<div class="card">
    <h2 style="font-size: 1.25rem;">{{ __('messages.other_cities') }}</h2>
    @include('partials.cities')
</div>
@endsection
