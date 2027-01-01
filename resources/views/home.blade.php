@extends('layouts.app')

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
