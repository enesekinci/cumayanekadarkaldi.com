@extends('layouts.app')

@section('title', $pageTitle ?? __('messages.namaz_title', ['city' => $city]) . ' | ' . __('messages.site_title'))
@section('meta_description', $pageDescription ?? ($weeklyTimes ? __('messages.namaz_description', ['city' => $city] + $weeklyTimes[0]) : __('messages.namaz_title', ['city' => $city])))

@section('content')
<div class="card">
    <h1 style="font-size: 1.75rem; color: var(--primary-dark);">{{ __('messages.namaz_h1', ['city' => $city]) }}</h1>
    @if($period)
        @include('partials.period')
    @else
        <p style="color: #dc2626; margin-top: 1rem;">{{ __('messages.times_unavailable') }}</p>
    @endif
    @include('partials.today', ['day' => $weeklyTimes[0] ?? null])
</div>

@include('partials.times-table', ['heading' => __('messages.next_30_days'), 'rows' => $weeklyTimes])
@include('partials.city-links')
@include('partials.districts')

<div class="card">
    <h2 style="font-size: 1.25rem;">{{ __('messages.other_cities') }}</h2>
    @include('partials.cities')
</div>
@endsection
