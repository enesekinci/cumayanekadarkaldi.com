@extends('guides.layout')
@section('guide')
<p>Günde beş vakit namazın farzları toplam 17 rekattır. Sünnetler ve vitirle birlikte 40 rekat eder.</p>
<div style="overflow-x: auto;">
<table class="prayer-table">
    <thead><tr><th>Namaz</th><th>İlk sünnet</th><th>Farz</th><th>Son sünnet</th><th>Vitir</th><th>Toplam</th></tr></thead>
    <tbody>
        <tr><td>Sabah</td><td>2</td><td>2</td><td>-</td><td>-</td><td>4</td></tr>
        <tr><td>Öğle</td><td>4</td><td>4</td><td>2</td><td>-</td><td>10</td></tr>
        <tr><td>İkindi</td><td>4</td><td>4</td><td>-</td><td>-</td><td>8</td></tr>
        <tr><td>Akşam</td><td>-</td><td>3</td><td>2</td><td>-</td><td>5</td></tr>
        <tr><td>Yatsı</td><td>4</td><td>4</td><td>2</td><td>3</td><td>13</td></tr>
        <tr><td>Cuma</td><td>4</td><td>2</td><td>4</td><td>-</td><td>10</td></tr>
    </tbody>
</table>
</div>
<h2>Vakitler ne zaman başlar ve biter?</h2>
<ul>
    <li><strong>Sabah:</strong> imsaktan güneş doğana kadar</li>
    <li><strong>Öğle:</strong> öğle ezanından ikindi vaktine kadar</li>
    <li><strong>İkindi:</strong> ikindi ezanından güneş batana kadar</li>
    <li><strong>Akşam:</strong> güneş battıktan yatsı vaktine kadar</li>
    <li><strong>Yatsı:</strong> yatsı ezanından imsaka kadar</li>
</ul>
<p>Güneş doğarken, tam tepedeyken ve batarken namaz kılınmaz. Yalnız o günün ikindi farzı kılınmamışsa güneş batarken de kılınabilir.</p>
<h2>Yolculukta</h2>
<p>Dinen yolcu sayılan kişi dört rekatlı farzları iki rekat kılar. Sabah, akşam ve vitir kısaltılmaz.</p>
<p><a href="/namaz-vakitleri">İlinizin namaz vakitlerine bakın</a></p>
@endsection
