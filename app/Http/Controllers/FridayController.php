<?php

namespace App\Http\Controllers;

use App\Services\CityLocator;
use App\Services\LocationService;
use App\Services\PrayerTimeService;
use App\Support\IslamicCalendar;
use App\Support\SitePages;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class FridayController extends Controller
{
    public function __construct(
        private PrayerTimeService $prayerTimeService,
        private LocationService $locationService,
        private CityLocator $cityLocator,
    ) {}

    public function home(Request $request)
    {
        // Öncelik: seçilen şehir > önceki seçim > IP'den tahmin
        $selected = $this->validCity($request->query('city'));
        $remembered = $this->validCity($request->cookie('city'));
        $city = $selected ?? $remembered ?? $this->locationService->detectCity();

        if ($selected) {
            Cookie::queue('city', $selected, 60 * 24 * 30);
        }

        $now = Carbon::now('Europe/Istanbul');
        $days = $this->prayerTimeService->getWeeklyTimes($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);

        return view('home', [
            'city' => $this->prayerTimeService->formatCityName($city),
            'normalizedCity' => $city,
            // Cuma günü vakit girene kadar cuma öne çıkar, sonra sıradaki vakte geçilir.
            'friday' => $nextFriday?->isSameDay($now) && $nextFriday->gt($now) ? $nextFriday : null,
            'period' => $this->prayerTimeService->getCurrentPeriod($city),
            'isRamadan' => IslamicCalendar::isRamadan(),
            'holyDay' => IslamicCalendar::nextHolyDay(),
            'days' => $days,
            'cities' => $this->prayerTimeService->getCityMapping(),
            'autoLocate' => ! $selected && ! $remembered,
            'cityPoints' => $this->cityLocator->points(),
            'maxDistance' => CityLocator::MAX_DISTANCE_KM,
            'alternates' => SitePages::alternates(SitePages::home(...)),
        ]);
    }

    public function city(Request $request)
    {
        [$type, $city] = SitePages::parseCitySlug($request->route('citySlug')) ?? abort(404);
        $city = $this->validCity($city) ?? abort(404);

        $days = $this->prayerTimeService->getWeeklyTimes($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);

        $data = [
            'type' => $type,
            'city' => $this->prayerTimeService->formatCityName($city),
            'normalizedCity' => $city,
            'fridayTime' => $nextFriday?->format('H:i'),
            'nextFriday' => $nextFriday,
            'schemaDate' => $nextFriday?->toIso8601String(),
            'weeklyTimes' => array_slice($days, 0, 30),
            'cities' => $this->prayerTimeService->getCityMapping(),
            'locale' => app()->getLocale(),
            'isRamadan' => IslamicCalendar::isRamadan(),
            'alternates' => SitePages::alternates(fn (string $locale) => SitePages::city($type, $city, $locale)),
        ];

        if ($type === 'cuma') {
            return view('city', $data);
        }

        if ($type === 'namaz') {
            return view('prayer', $data + ['period' => $this->prayerTimeService->getCurrentPeriod($city)]);
        }

        $ramadan = IslamicCalendar::upcomingRamadan();

        return view('iftar', $data + [
            'iftar' => $this->prayerTimeService->getNextIftar($city),
            'ramadanStart' => $ramadan ? Carbon::parse($ramadan['start']) : null,
            'ramadanDays' => $ramadan
                ? array_values(array_filter($days, fn (array $day) => $day['date'] >= $ramadan['start'] && $day['date'] <= $ramadan['end']))
                : [],
        ]);
    }

    public function hub(Request $request)
    {
        $type = $request->route()->defaults['type'];

        return view('hub', [
            'type' => $type,
            'cities' => $this->prayerTimeService->getCityMapping(),
            'alternates' => SitePages::alternates(fn (string $locale) => SitePages::hub($type, $locale)),
        ]);
    }

    public function apiFridayTime(Request $request)
    {
        $city = $this->validCity($request->query('city', 'istanbul'));

        if (! $city) {
            return response()->json(['error' => 'invalid_city'], 404);
        }

        $fridayTime = $this->prayerTimeService->getFridayTime($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);
        $weeklyTimes = array_slice($this->prayerTimeService->getWeeklyTimes($city), 0, 31);

        if (! $nextFriday) {
            return response()->json(['error' => 'times_unavailable'], 503, ['Retry-After' => 300]);
        }

        return response()->json([
            'city' => $this->prayerTimeService->formatCityName($city),
            'friday_time' => $fridayTime,
            'next_friday' => $nextFriday?->toDateTimeString(),
            'weekly_times' => $weeklyTimes,
        ]);
    }

    public function widget(Request $request)
    {
        $city = $request->route('city');
        $normalizedCity = $this->prayerTimeService->normalizeCity($city);
        
        if (!$this->prayerTimeService->isValidCity($city)) {
            abort(404);
        }

        $formattedCity = $this->prayerTimeService->formatCityName($city);
        $fridayTime = $this->prayerTimeService->getFridayTime($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);

        return view('widget', [
            'city' => $formattedCity,
            'normalizedCity' => $normalizedCity,
            'fridayTime' => $fridayTime,
            'nextFriday' => $nextFriday,
            'locale' => app()->getLocale(),
        ]);
    }

    private function validCity(mixed $city): ?string
    {
        return is_string($city) && $this->prayerTimeService->isValidCity($city)
            ? $this->prayerTimeService->normalizeCity($city)
            : null;
    }
}
