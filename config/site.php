<?php

return [
    // Canonical, hreflang, site haritası ve API atfı hep bu adresi kullanır.
    'url' => env('SITE_URL', 'https://cumayanekadarkaldi.com'),

    // Her yıl Diyanet'in yeni takvimiyle güncellenmeli. Kandiller gecenin başladığı akşamın tarihidir.
    'ramadan' => [
        ['start' => '2027-02-08', 'end' => '2027-03-08'],
    ],

    'holy_days' => [
        ['date' => '2027-01-04', 'name' => 'Miraç Kandili', 'note' => 'Recep ayının 27. gecesi'],
        ['date' => '2027-01-22', 'name' => 'Berat Kandili', 'note' => 'Şaban ayının 15. gecesi'],
        ['date' => '2027-02-08', 'name' => 'Ramazan Başlangıcı', 'note' => 'İlk oruç günü'],
        ['date' => '2027-03-05', 'name' => 'Kadir Gecesi', 'note' => 'Ramazan ayının 27. gecesi'],
        ['date' => '2027-03-08', 'name' => 'Ramazan Bayramı Arefesi', 'note' => 'Ramazan ayının son günü'],
        ['date' => '2027-03-09', 'name' => 'Ramazan Bayramı', 'note' => '3 gün, 9-11 Mart'],
        ['date' => '2027-05-15', 'name' => 'Kurban Bayramı Arefesi', 'note' => 'Zilhicce ayının 9. günü'],
        ['date' => '2027-05-16', 'name' => 'Kurban Bayramı', 'note' => '4 gün, 16-19 Mayıs'],
        ['date' => '2027-06-06', 'name' => 'Hicri Yılbaşı', 'note' => '1 Muharrem 1449'],
        ['date' => '2027-06-15', 'name' => 'Aşure Günü', 'note' => 'Muharrem ayının 10. günü'],
        ['date' => '2027-08-13', 'name' => 'Mevlid Kandili', 'note' => 'Rebiülevvel ayının 12. gecesi'],
        ['date' => '2027-11-29', 'name' => 'Üç Ayların Başlangıcı', 'note' => 'Recep ayının ilk günü'],
        ['date' => '2027-12-02', 'name' => 'Regaib Kandili', 'note' => 'Recep ayının ilk cuma gecesi'],
        ['date' => '2027-12-24', 'name' => 'Miraç Kandili', 'note' => 'Recep ayının 27. gecesi'],
    ],

    'guides' => [
        'cuma-namazi-nasil-kilinir' => ['title' => 'Cuma Namazı Nasıl Kılınır?', 'description' => 'Cuma namazı kaç rekat, kimlere farzdır, sırasıyla nasıl kılınır?'],
        'namaz-rekatlari' => ['title' => 'Namazlar Kaç Rekat?', 'description' => 'Beş vakit namazın, vitrin ve cumanın sünnet ve farz rekat sayıları tek tabloda.'],
        'abdest-nasil-alinir' => ['title' => 'Abdest Nasıl Alınır?', 'description' => 'Abdestin farzları, adım adım alınışı ve abdesti bozan durumlar.'],
        'oruc-rehberi' => ['title' => 'Oruç Rehberi', 'description' => 'Oruç ne zaman başlar ve biter, kimler tutmayabilir, hangi günlerde tutulmaz?'],
        'zekat-hesaplama' => ['title' => 'Zekat Hesaplama', 'description' => 'Nisap miktarı, zekat oranı ve basit zekat hesaplama aracı.'],
        'bayram-namazi-nasil-kilinir' => ['title' => 'Bayram Namazı Nasıl Kılınır?', 'description' => 'Bayram namazının vakti, tekbirleri ve adım adım kılınışı.'],
    ],
];
