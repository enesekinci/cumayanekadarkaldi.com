@extends('layouts.app')

@section('title', '2027 Dini Günler, Kandiller ve Bayramlar | ' . __('messages.site_title'))
@section('meta_description', '2027 kandil, Ramazan, Kadir Gecesi, Ramazan Bayramı ve Kurban Bayramı tarihleri. Sıradaki dini güne kaç gün kaldı?')

@section('content')
<div class="card text-card">
    <h1>2027 Dini Günler Takvimi</h1>
    @if($next)
        <p>Sıradaki dini gün <strong>{{ $next['name'] }}</strong>: {{ $next['carbon']->locale('tr')->translatedFormat('j F Y l') }}, {{ mb_strtolower(trans_choice('messages.days_left', $next['days_left'])) }}.</p>
    @endif
    <div style="overflow-x: auto;">
        <table class="prayer-table">
            <thead><tr><th>Tarih</th><th>Dini gün</th><th>Açıklama</th><th>Kalan</th></tr></thead>
            <tbody>
                @foreach($days as $day)
                    <tr @class(['highlight' => $next && $day['date'] === $next['date']])>
                        <td>{{ $day['carbon']->locale('tr')->translatedFormat('j F l') }}</td>
                        <td>{{ $day['name'] }}</td>
                        <td>{{ $day['note'] }}</td>
                        <td>{{ $day['days_left'] >= 0 ? trans_choice('messages.days_left', $day['days_left']) : 'Geçti' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p style="margin-top: 1rem;">Kandiller, gecenin başladığı akşamın tarihiyle yazılır. Dini günlerde gün, akşam ezanıyla başlar.</p>
    <p><a href="/iftar-vakitleri">Ramazan imsakiyesi için ilinizi seçin</a></p>
</div>
@endsection
