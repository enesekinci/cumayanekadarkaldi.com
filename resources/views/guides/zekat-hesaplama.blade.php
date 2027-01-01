@extends('guides.layout')
@section('guide')
<p>Zekat, dinen zengin sayılan Müslümanın yılda bir kez malının belirli bir bölümünü ihtiyaç sahiplerine vermesidir. Altın, para ve ticaret malında oran kırkta bir, yani yüzde 2,5'tir.</p>
<h2>Kimlere farzdır?</h2>
<p>Borçları ve temel ihtiyaçları dışında en az 80,18 gram altın değerinde mala sahip olan ve bu malın üzerinden bir kameri yıl geçen kişiye farzdır. Bu sınıra nisap denir.</p>
<h2>Zekat hesaplama aracı</h2>
<form id="zekat">
    <label>Altının gram fiyatı (TL) <input type="number" name="gold" min="0" step="0.01" inputmode="decimal" required></label>
    <label>Nakit, döviz ve banka hesapları (TL) <input type="number" name="cash" min="0" step="0.01" inputmode="decimal"></label>
    <label>Altının toplam gramı <input type="number" name="grams" min="0" step="0.01" inputmode="decimal"></label>
    <label>Ticaret malı ve alacaklar (TL) <input type="number" name="goods" min="0" step="0.01" inputmode="decimal"></label>
    <label>Borçlar (TL) <input type="number" name="debt" min="0" step="0.01" inputmode="decimal"></label>
    <button type="submit" class="copy-btn">Hesapla</button>
    <p id="zekatSonuc" role="status" style="font-size: 1.25rem; font-weight: 600; margin-top: 0.75rem;"></p>
</form>
<p>Yazdığınız tutarlar cihazınızdan çıkmaz. Araç yalnızca para, altın ve ticaret malı içindir. Tarım ürünleri ve hayvanlarda oranlar farklıdır.</p>
<h2>Kimlere verilir, kimlere verilmez?</h2>
<p>Yoksullara, borçlulara ve yolda kalmışlara verilir. Anne, baba, dede, nine, çocuk, torun ve eşe verilmez. Kardeş, amca, hala, dayı ve teyze ihtiyaç sahibiyse verilebilir.</p>
@endsection

@push('scripts')
<script>
document.getElementById('zekat').addEventListener('submit', function(event) {
    event.preventDefault();
    const value = name => Number(this.elements[name].value) || 0;
    const money = n => n.toLocaleString('tr-TR', { style: 'currency', currency: 'TRY' });
    const nisab = 80.18 * value('gold');
    const total = value('cash') + value('grams') * value('gold') + value('goods') - value('debt');
    document.getElementById('zekatSonuc').textContent = total >= nisab
        ? 'Zekat tutarı: ' + money(total / 40)
        : 'Malınız nisap miktarının (' + money(nisab) + ') altında, zekat gerekmez.';
});
</script>
@endpush
