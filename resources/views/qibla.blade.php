@extends('layouts.app')

@section('title', 'Kıble Yönü: 81 İl İçin Kıble Açısı | ' . __('messages.site_title'))
@section('meta_description', 'Bulunduğunuz yerin kıble açısını konumunuzla öğrenin. 81 il merkezi için kuzeyden saat yönünde kıble açıları.')

@section('content')
<div class="card text-card">
    <h1>Kıble Yönü</h1>
    <p>Kıble açısı, gerçek kuzeyden saat yönüne doğru ölçülür. Türkiye'de kıble, ile göre güneydoğu ile güney-güneybatı arasındadır.</p>
    <p>{{ $city }} için kıble açısı: <strong style="font-size: 1.25rem;">{{ number_format($cityBearing, 1, ',', '') }}°</strong></p>
    <button type="button" class="copy-btn" id="qiblaLocate">Bulunduğum noktaya göre hesapla</button>
    <p id="qiblaResult" role="status" style="font-size: 1.25rem; font-weight: 600; margin-top: 0.75rem;"></p>
    <p>Telefon pusulası metal eşya, mıknatıslı kılıf ve elektronik cihazlardan etkilenir. Pusulanın gösterdiği manyetik kuzey de gerçek kuzeyden birkaç derece farklıdır. Yakınınızdaki caminin yönüyle karşılaştırın.</p>

    <h2>İl merkezlerine göre kıble açıları</h2>
    <table class="prayer-table">
        <thead><tr><th>İl</th><th>Kıble açısı</th></tr></thead>
        <tbody>
            @foreach($bearings as $name => $bearing)
                <tr><td>{{ $name }}</td><td>{{ number_format($bearing, 1, ',', '') }}°</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const button = document.getElementById('qiblaLocate');
    const result = document.getElementById('qiblaResult');
    if (!navigator.geolocation) { button.hidden = true; return; }

    // Konum tarayıcıdan çıkmaz.
    button.addEventListener('click', function() {
        result.textContent = @json(__('messages.locating'));
        navigator.geolocation.getCurrentPosition(function(position) {
            const rad = Math.PI / 180;
            const [kaabaLat, kaabaLng] = @json($kaaba);
            const lat = position.coords.latitude * rad;
            const diff = (kaabaLng - position.coords.longitude) * rad;
            const angle = Math.atan2(Math.sin(diff), Math.cos(lat) * Math.tan(kaabaLat * rad) - Math.sin(lat) * Math.cos(diff)) / rad;
            result.textContent = 'Kıble açınız: ' + ((angle + 360) % 360).toFixed(1).replace('.', ',') + '° (kuzeyden saat yönüne)';
        }, function() {
            result.textContent = 'Konum alınamadı. Tarayıcıda konum iznini açın ya da aşağıdan ilinize bakın.';
        }, { timeout: 10000, maximumAge: 600000 });
    });
})();
</script>
@endpush
