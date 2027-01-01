@extends('layouts.app')

@section('title', 'İbadet Rehberi | ' . __('messages.site_title'))
@section('meta_description', 'Cuma ve bayram namazı, namaz rekatları, abdest, oruç ve zekat hakkında kısa ve anlaşılır bilgiler.')

@section('content')
<div class="card text-card">
    <h1>İbadet Rehberi</h1>
    @foreach($guides as $slug => $guide)
        <h2><a href="/rehber/{{ $slug }}">{{ $guide['title'] }}</a></h2>
        <p>{{ $guide['description'] }}</p>
    @endforeach
</div>
@endsection
