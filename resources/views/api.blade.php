@extends('layouts.app')

@section('title', 'Ücretsiz Namaz Vakitleri API | ' . __('messages.site_title'))
@section('meta_description', '81 il için ücretsiz namaz, iftar ve cuma vakitleri API. Üyelik ve anahtar gerekmez, tek şart kaynak bağlantısı.')

@section('content')
<div class="card text-card">
    <h1>Ücretsiz Namaz Vakitleri API</h1>
    <p>81 ilin imsak, güneş, öğle, ikindi, akşam ve yatsı vakitlerini sitenizde ya da uygulamanızda kullanabilirsiniz. Üyelik ve anahtar gerekmez.</p>

    <h2>Kullanım şartı</h2>
    <p>Vakitleri gösterdiğiniz sayfaya ya da uygulamanızın "Hakkında" ekranına bize giden, görünür bir bağlantı koyun:</p>
    <pre>&lt;a href="https://cumayanekadarkaldi.com/istanbul-namaz-vakitleri"&gt;Namaz vakitleri: cumayanekadarkaldi.com&lt;/a&gt;</pre>
    <p>Her yanıttaki <code>attribution.html</code> alanında seçtiğiniz ilin hazır bağlantısı bulunur. Bağlantı koymayan kullanımları kapatabiliriz.</p>

    <h2>Vakitler</h2>
    <pre>GET https://cumayanekadarkaldi.com/api/v1/times?city=istanbul&amp;days=7</pre>
    <ul>
        <li><code>city</code>: il kısa adı, zorunlu. Tüm liste: <a href="/api/v1/cities">/api/v1/cities</a></li>
        <li><code>days</code>: 1 ile 30 arası gün sayısı, yazılmazsa 7</li>
    </ul>
    <pre>const res = await fetch('https://cumayanekadarkaldi.com/api/v1/times?city=istanbul&amp;days=1');
const { days, attribution } = await res.json();
console.log(days[0].maghrib, attribution.html);</pre>

    <h2>Sınırlar</h2>
    <ul>
        <li>Dakikada 60 istek. Aşılırsa 429 döner.</li>
        <li>Yanıtları en az birkaç saat saklamanızı öneririz, günlük vakitler nadiren değişir.</li>
        <li>Bilinmeyen il için 404, vakit alınamazsa 503 döner.</li>
        <li>Hizmet olduğu gibi sunulur, kesintisiz çalışacağı garanti edilmez.</li>
    </ul>

    <h2>Kod yazmadan: widget</h2>
    <p><a href="/cuma-saatleri">İlinizin cuma sayfasındaki</a> hazır kodu sitenize yapıştırın.</p>
</div>
@endsection
