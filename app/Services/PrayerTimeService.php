<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PrayerTimeService
{
    private const TIMEZONE = 'Europe/Istanbul';

    private const CACHE_TTL = 3888000; // 45 gün; vakitler değişmez, süre yalnızca temizlik için

    private const REFRESH_WHEN_DAYS_LEFT = 10;

    private const FETCH_DAYS = 75; // Ramazan imsakiyesi önceden görünsün

    private const RETRY_AFTER = 300; // API hata verirse 5 dakika tekrar deneme

    private const FRIDAY_DISPLAY_MINUTES = 60; // Vakit girince bu süre "geldi" yazar, sonra haftaya geçer

    public function getFridayTime(string $city): ?string
    {
        return $this->getNextFridayDateTime($city)?->format('H:i');
    }

    public function getNextFridayDateTime(string $city): ?Carbon
    {
        $now = Carbon::now(self::TIMEZONE);

        foreach ($this->getWeeklyTimes($city) as $day) {
            $friday = Carbon::parse($day['date'].' '.$day['dhuhr'], self::TIMEZONE);

            if ($friday->isFriday() && $friday->copy()->addMinutes(self::FRIDAY_DISPLAY_MINUTES)->gte($now)) {
                return $friday;
            }
        }

        return null;
    }

    /**
     * İçinde bulunulan vakit ve sıradaki vakit. Güneş doğduktan öğleye kadar
     * farz namaz vakti olmadığı için "current" boş döner.
     *
     * @return array{current: ?string, next: string, at: Carbon}|null
     */
    public function getCurrentPeriod(string $city): ?array
    {
        $now = Carbon::now(self::TIMEZONE);
        $current = 'isha'; // İmsaktan önce yatsı vakti sürer

        foreach (array_slice($this->getWeeklyTimes($city), 0, 2) as $day) {
            foreach (['imsak', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $name) {
                $at = Carbon::parse($day['date'].' '.$day[$name], self::TIMEZONE);

                if ($at->gt($now)) {
                    return ['current' => $current === 'sunrise' ? null : $current, 'next' => $name, 'at' => $at];
                }

                $current = $name;
            }
        }

        return null;
    }

    /** Sıradaki iftar (akşam ezanı) */
    public function getNextIftar(string $city): ?Carbon
    {
        foreach ($this->getWeeklyTimes($city) as $day) {
            $at = Carbon::parse($day['date'].' '.$day['maghrib'], self::TIMEZONE);

            if ($at->isFuture()) {
                return $at;
            }
        }

        return null;
    }

    /** Bugünden başlayarak eldeki günlerin vakitleri, tarih sırasıyla. */
    public function getWeeklyTimes(string $city): array
    {
        $city = $this->normalizeCity($city);

        if (! $this->getCityId($city)) {
            return [];
        }

        $today = Carbon::today(self::TIMEZONE)->toDateString();
        $days = [];

        foreach ($this->getStoredDays($city) as $date => $times) {
            if ($date >= $today) {
                $days[] = [
                    'date' => $date,
                    'day_name' => Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('l'),
                ] + $times;
            }
        }

        return $days;
    }

    /**
     * Veri bitmeye yaklaşınca yenilenir. API yanıt vermezse eldeki günler
     * kullanılmaya devam eder; boş yanıt hiçbir zaman saklanmaz.
     */
    private function getStoredDays(string $city): array
    {
        $cacheKey = "prayer_days_v2_{$city}";
        $stored = Cache::get($cacheKey, []);
        $today = Carbon::today(self::TIMEZONE);
        $neededUntil = $today->copy()->addDays(self::REFRESH_WHEN_DAYS_LEFT)->toDateString();

        $isFresh = isset($stored[$today->toDateString()]) && array_key_last($stored) >= $neededUntil;

        if ($isFresh || Cache::has("{$cacheKey}_retry")) {
            return $stored;
        }

        $fetched = $this->fetchDays($city);

        if (! $fetched) {
            Cache::put("{$cacheKey}_retry", true, self::RETRY_AFTER);

            return $stored;
        }

        $days = array_filter(
            array_merge($stored, $fetched),
            fn (string $date): bool => $date >= $today->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );
        ksort($days);
        Cache::put($cacheKey, $days, self::CACHE_TTL);

        return $days;
    }

    public function getCityMapping(): array
    {
        return [
            'adana' => 'Adana',
            'adiyaman' => 'Adıyaman',
            'afyonkarahisar' => 'Afyonkarahisar',
            'agri' => 'Ağrı',
            'amasya' => 'Amasya',
            'ankara' => 'Ankara',
            'antalya' => 'Antalya',
            'artvin' => 'Artvin',
            'aydin' => 'Aydın',
            'balikesir' => 'Balıkesir',
            'bilecik' => 'Bilecik',
            'bingol' => 'Bingöl',
            'bitlis' => 'Bitlis',
            'bolu' => 'Bolu',
            'burdur' => 'Burdur',
            'bursa' => 'Bursa',
            'canakkale' => 'Çanakkale',
            'cankiri' => 'Çankırı',
            'corum' => 'Çorum',
            'denizli' => 'Denizli',
            'diyarbakir' => 'Diyarbakır',
            'edirne' => 'Edirne',
            'elazig' => 'Elazığ',
            'erzincan' => 'Erzincan',
            'erzurum' => 'Erzurum',
            'eskisehir' => 'Eskişehir',
            'gaziantep' => 'Gaziantep',
            'giresun' => 'Giresun',
            'gumushane' => 'Gümüşhane',
            'hakkari' => 'Hakkari',
            'hatay' => 'Hatay',
            'isparta' => 'Isparta',
            'mersin' => 'Mersin',
            'istanbul' => 'İstanbul',
            'izmir' => 'İzmir',
            'kars' => 'Kars',
            'kastamonu' => 'Kastamonu',
            'kayseri' => 'Kayseri',
            'kirklareli' => 'Kırklareli',
            'kirsehir' => 'Kırşehir',
            'kocaeli' => 'Kocaeli',
            'konya' => 'Konya',
            'kutahya' => 'Kütahya',
            'malatya' => 'Malatya',
            'manisa' => 'Manisa',
            'kahramanmaras' => 'Kahramanmaraş',
            'mardin' => 'Mardin',
            'mugla' => 'Muğla',
            'mus' => 'Muş',
            'nevsehir' => 'Nevşehir',
            'nigde' => 'Niğde',
            'ordu' => 'Ordu',
            'rize' => 'Rize',
            'sakarya' => 'Sakarya',
            'samsun' => 'Samsun',
            'siirt' => 'Siirt',
            'sinop' => 'Sinop',
            'sivas' => 'Sivas',
            'tekirdag' => 'Tekirdağ',
            'tokat' => 'Tokat',
            'trabzon' => 'Trabzon',
            'tunceli' => 'Tunceli',
            'sanliurfa' => 'Şanlıurfa',
            'usak' => 'Uşak',
            'van' => 'Van',
            'yozgat' => 'Yozgat',
            'zonguldak' => 'Zonguldak',
            'aksaray' => 'Aksaray',
            'bayburt' => 'Bayburt',
            'karaman' => 'Karaman',
            'kirikkale' => 'Kırıkkale',
            'batman' => 'Batman',
            'sirnak' => 'Şırnak',
            'bartin' => 'Bartın',
            'ardahan' => 'Ardahan',
            'igdir' => 'Iğdır',
            'yalova' => 'Yalova',
            'karabuk' => 'Karabük',
            'kilis' => 'Kilis',
            'osmaniye' => 'Osmaniye',
            'duzce' => 'Düzce',
        ];
    }

    public function getCityIds(): array
    {
        return [
            'adana' => 9146, 'adiyaman' => 9158, 'afyonkarahisar' => 9167, 'agri' => 9185,
            'aksaray' => 9193, 'amasya' => 9198, 'ankara' => 9206, 'antalya' => 9225,
            'ardahan' => 9238, 'artvin' => 9246, 'aydin' => 9252, 'balikesir' => 9270,
            'bartin' => 9285, 'batman' => 9288, 'bayburt' => 9295, 'bilecik' => 9297,
            'bingol' => 9303, 'bitlis' => 9311, 'bolu' => 9315, 'burdur' => 9327,
            'bursa' => 9335, 'canakkale' => 9352, 'cankiri' => 9359, 'corum' => 9370,
            'denizli' => 9392, 'diyarbakir' => 9402, 'duzce' => 9414, 'edirne' => 9419,
            'elazig' => 9432, 'erzincan' => 9440, 'erzurum' => 9451, 'eskisehir' => 9470,
            'gaziantep' => 9479, 'giresun' => 9494, 'gumushane' => 9501, 'hakkari' => 9507,
            'hatay' => 20089, 'igdir' => 9522, 'isparta' => 9528, 'istanbul' => 9541,
            'izmir' => 9560, 'kahramanmaras' => 9577, 'karabuk' => 9581, 'karaman' => 9587,
            'kars' => 9594, 'kastamonu' => 9609, 'kayseri' => 9620, 'kilis' => 9629,
            'kirikkale' => 9635, 'kirklareli' => 9638, 'kirsehir' => 9646, 'kocaeli' => 9654,
            'konya' => 9676, 'kutahya' => 9689, 'malatya' => 9703, 'manisa' => 9716,
            'mardin' => 9726, 'mersin' => 9737, 'mugla' => 9747, 'mus' => 9755,
            'nevsehir' => 9760, 'nigde' => 9766, 'ordu' => 9782, 'osmaniye' => 9788,
            'rize' => 9799, 'sakarya' => 9807, 'samsun' => 9819, 'sanliurfa' => 9831,
            'siirt' => 9839, 'sinop' => 9847, 'sirnak' => 9854, 'sivas' => 9868,
            'tekirdag' => 9879, 'tokat' => 9887, 'trabzon' => 9905, 'tunceli' => 9914,
            'usak' => 9919, 'van' => 9930, 'yalova' => 9935, 'yozgat' => 9949,
            'zonguldak' => 9955,
        ];
    }

    /** İlçe anahtarı "kocaeli-gebze" biçimindedir. @return array{key: string, province: string, name: string, id: int}|null */
    public function getDistrict(string $key): ?array
    {
        [$province, $slug] = array_pad(explode('-', $key, 2), 2, '');
        $district = config('districts')[$province][$slug] ?? null;

        return $district ? ['key' => $key, 'province' => $province] + $district : null;
    }

    /** @return array<string, string> İlin ilçeleri: anahtar => ad */
    public function getDistricts(string $province): array
    {
        $districts = [];

        foreach (config('districts')[$province] ?? [] as $slug => $district) {
            $districts["{$province}-{$slug}"] = $district['name'];
        }

        return $districts;
    }

    public function normalizeCity(string $city): string
    {
        if ($this->getDistrict($city)) {
            return $city;
        }

        $normalized = mb_strtolower(trim($city), 'UTF-8');
        $normalized = str_replace(['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ', 'Ğ', 'Ü', 'Ş', 'Ö', 'Ç'], 
                                  ['i', 'g', 'u', 's', 'o', 'c', 'i', 'g', 'u', 's', 'o', 'c'], 
                                  $normalized);
        $normalized = preg_replace('/[^a-z]/', '', $normalized);

        $mapping = [
            'afyon' => 'afyonkarahisar',
            'icel' => 'mersin',
            'maras' => 'kahramanmaras',
            'urfa' => 'sanliurfa',
        ];

        return $mapping[$normalized] ?? $normalized;
    }

    public function formatCityName(string $city): string
    {
        $normalized = $this->normalizeCity($city);
        $mapping = $this->getCityMapping();
        
        return $mapping[$normalized] ?? ucfirst($normalized);
    }

    public function isValidCity(string $city): bool
    {
        return array_key_exists($this->normalizeCity($city), $this->getCityMapping());
    }

    public function getCityId(string $city): ?int
    {
        $normalized = $this->normalizeCity($city);
        $ids = $this->getCityIds();
        
        return $ids[$normalized] ?? $this->getDistrict($normalized)['id'] ?? null;
    }

    /** İki kaynak da Diyanet vakitlerini aynı ilçe numaralarıyla verir; ilki olmazsa ikincisi denenir. */
    private function fetchDays(string $city): array
    {
        $cityId = $this->getCityId($city);
        $today = Carbon::today(self::TIMEZONE);

        $sources = [
            'imsakiyem' => fn (): array => $this->parseImsakiyem($this->request(
                "https://ezanvakti.imsakiyem.com/api/prayer-times/{$cityId}/range",
                ['startDate' => $today->toDateString(), 'endDate' => $today->copy()->addDays(self::FETCH_DAYS)->toDateString()],
            )),
            'emushaf' => fn (): array => $this->parseEmushaf($this->request(
                "https://ezanvakti.emushaf.net/vakitler/{$cityId}",
            )),
        ];

        foreach ($sources as $name => $fetch) {
            try {
                $days = $fetch();

                // Bugünü içermeyen yanıt işe yaramaz (ay dönümünde eski ay dönebiliyor).
                if (isset($days[$today->toDateString()])) {
                    return $days;
                }

                Log::warning('Prayer time source returned no usable days', ['source' => $name, 'city' => $city]);
            } catch (Throwable $e) {
                Log::warning('Prayer time source failed', ['source' => $name, 'city' => $city, 'error' => $e->getMessage()]);
            }
        }

        Log::error('All prayer time sources failed', ['city' => $city]);

        return [];
    }

    private function request(string $url, array $query = []): array
    {
        return (array) Http::connectTimeout(3)->timeout(8)->acceptJson()->get($url, $query)->throw()->json();
    }

    private function parseImsakiyem(array $body): array
    {
        $days = [];

        foreach ($body['data'] ?? [] as $day) {
            $times = $day['times'] ?? [];
            $this->addDay($days, substr($day['date'] ?? '', 0, 10), [
                $times['imsak'] ?? null, $times['gunes'] ?? null, $times['ogle'] ?? null,
                $times['ikindi'] ?? null, $times['aksam'] ?? null, $times['yatsi'] ?? null,
            ]);
        }

        return $days;
    }

    private function parseEmushaf(array $body): array
    {
        $days = [];

        foreach ($body as $day) {
            $date = implode('-', array_reverse(explode('.', $day['MiladiTarihKisa'] ?? '')));
            $this->addDay($days, $date, [
                $day['Imsak'] ?? null, $day['Gunes'] ?? null, $day['Ogle'] ?? null,
                $day['Ikindi'] ?? null, $day['Aksam'] ?? null, $day['Yatsi'] ?? null,
            ]);
        }

        return $days;
    }

    /** Eksik ya da bozuk günü atlar. */
    private function addDay(array &$days, string $date, array $times): void
    {
        foreach ($times as $time) {
            if (! is_string($time) || ! preg_match('/^\d{2}:\d{2}$/', $time)) {
                return;
            }
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return;
        }

        [$imsak, $sunrise, $dhuhr, $asr, $maghrib, $isha] = $times;

        $days[$date] = [
            'imsak' => $imsak, 'fajr' => $imsak, 'sunrise' => $sunrise, 'dhuhr' => $dhuhr,
            'asr' => $asr, 'maghrib' => $maghrib, 'isha' => $isha,
        ];
    }
}
