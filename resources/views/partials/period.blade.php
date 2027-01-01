@php
    $next = __('messages.' . $period['next']);
    $label = match (true) {
        $isRamadan && $period['next'] === 'maghrib' => __('messages.until_iftar'),
        $isRamadan && $period['next'] === 'imsak' => __('messages.until_sahur_ends'),
        $period['next'] === 'sunrise' => __('messages.until_sunrise'),
        $period['current'] === null => __('messages.until_enters', ['next' => $next]),
        default => __('messages.until_changes', ['current' => __('messages.' . $period['current']), 'next' => $next]),
    };
    $currentKey = $period['current'] === 'imsak' ? 'fajr' : $period['current'];
@endphp
@if($currentKey)
    <p class="time-label">{{ __('messages.now_in', ['period' => __('messages.' . $currentKey)]) }}</p>
@endif
@include('partials.countdown', ['target' => $period['at']])
<div class="countdown-label">{{ $label }} ({{ $period['at']->format('H:i') }})</div>
