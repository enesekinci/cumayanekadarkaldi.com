@extends('layouts.app')

@section('title', __("messages.hub_{$type}_h1") . ' | ' . __('messages.site_title'))
@section('meta_description', __('messages.hub_description', ['title' => __("messages.hub_{$type}_h1")]))

@section('content')
<div class="card">
    <h1 style="font-size: 1.75rem; color: var(--primary-dark);">{{ __("messages.hub_{$type}_h1") }}</h1>
    <p>{{ __('messages.hub_intro') }}</p>
    @include('partials.cities')
</div>
@endsection
