{{-- Hedefe ulaşınca $done yazısı gösterilir; verilmezse sıradaki vakit için sayfa yenilenir. --}}
<div class="countdown" id="countdown" role="timer" data-target="{{ $target->getTimestampMs() }}" data-now="{{ now()->getTimestampMs() }}">--:--:--</div>

@push('scripts')
<script>
(function() {
    const el = document.getElementById('countdown');
    const done = @json($done ?? null);
    const pad = n => String(n).padStart(2, '0');
    // Cihaz saati yanlış olabilir; sunucu saati ve sayfada geçen süre kullanılır.
    const remainingAtLoad = Number(el.dataset.target) - Number(el.dataset.now);
    const loadedAt = performance.now();
    let timer;

    function update() {
        const left = Math.ceil((remainingAtLoad - (performance.now() - loadedAt)) / 1000);
        if (left <= 0) {
            clearInterval(timer);
            el.textContent = done || '00:00:00';
            if (!done) setTimeout(function() { window.location.reload(); }, 1500);
            return;
        }
        const days = Math.floor(left / 86400);
        el.textContent = (days ? days + @json(__('messages.day_short')) + ' ' : '')
            + [Math.floor(left % 86400 / 3600), Math.floor(left % 3600 / 60), left % 60].map(pad).join(':');
    }

    timer = setInterval(update, 1000);
    update();

    // Önbellekten geri gelen ya da uyuyan sekmede süre bayatlamasın.
    window.addEventListener('pageshow', function(e) { if (e.persisted) window.location.reload(); });
    let hiddenAt = 0;
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) hiddenAt = Date.now();
        else if (hiddenAt && Date.now() - hiddenAt > 600000) window.location.reload();
    });
})();
</script>
@endpush
