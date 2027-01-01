<?php

namespace App\Http\Controllers;

use App\Services\PrayerTimeService;
use App\Services\VisitorCity;
use App\Support\IslamicCalendar;
use App\Support\SitePages;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FridayController extends Controller
{
    public function __construct(
        private PrayerTimeService $prayerTimeService,
        private VisitorCity $visitorCity,
    ) {}

    public function home(Request $request)
    {
        [$city, $autoLocate] = $this->visitorCity->resolve($request);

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
            'autoLocate' => $autoLocate,
            'pickerAction' => SitePages::home(),
            'alternates' => SitePages::alternates(SitePages::home(...)),
        ]);
    }

    public function city(Request $request)
    {
        [$type, $city] = SitePages::parseCitySlug($request->route('citySlug')) ?? abort(404);

        if ($type === 'namaz' && app()->getLocale() === 'tr' && $district = $this->prayerTimeService->getDistrict($city)) {
            return $this->districtView($district);
        }

        $city = $this->visitorCity->validCity($city) ?? abort(404);

        return $this->cityView($type, $city, [
            'cityPage' => true,
            'alternates' => SitePages::alternates(fn (string $locale) => SitePages::city($type, $city, $locale)),
        ]);
    }

    /** Menü sekmeleri: ziyaretçinin kendi ilinin vakitleri, altında bütün iller. */
    public function hub(Request $request)
    {
        $type = $request->route()->defaults['type'];
        [$city, $autoLocate] = $this->visitorCity->resolve($request);
        $title = __("messages.hub_{$type}_h1");

        return $this->cityView($type, $city, [
            'autoLocate' => $autoLocate,
            'pageTitle' => $title.' | '.__('messages.site_title'),
            'pageDescription' => __('messages.hub_description', ['title' => $title]),
            'alternates' => SitePages::alternates(fn (string $locale) => SitePages::hub($type, $locale)),
        ]);
    }

    /** @param array{key: string, province: string, name: string, id: int} $district */
    private function districtView(array $district)
    {
        $days = $this->prayerTimeService->getWeeklyTimes($district['key']);
        $provinceToday = $this->prayerTimeService->getWeeklyTimes($district['province'])[0] ?? null;

        // Vakit yokken 503: arama motoru boş sayfayı kaydetmesin.
        return response()->view('district', [
            'cityPage' => true,
            'city' => $district['name'],
            'districtKey' => $district['key'],
            'normalizedCity' => $district['province'],
            'province' => $this->prayerTimeService->formatCityName($district['province']),
            'weeklyTimes' => array_slice($days, 0, 30),
            'maghribDiff' => $days && $provinceToday
                ? (int) Carbon::parse($provinceToday['maghrib'])->diffInMinutes(Carbon::parse($days[0]['maghrib']))
                : null,
            'nextFriday' => $this->prayerTimeService->getNextFridayDateTime($district['key']),
            'period' => $this->prayerTimeService->getCurrentPeriod($district['key']),
            'isRamadan' => IslamicCalendar::isRamadan(),
            'districts' => $this->prayerTimeService->getDistricts($district['province']),
            'cities' => $this->prayerTimeService->getCityMapping(),
            'pickerAction' => SitePages::hub('namaz'),
        ], $days ? 200 : 503);
    }

    private function cityView(string $type, string $city, array $extra)
    {
        $days = $this->prayerTimeService->getWeeklyTimes($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);

        $data = $extra + [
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
            'pickerAction' => SitePages::hub($type),
        ];

        if ($type === 'cuma') {
            return view('city', $data);
        }

        if ($type === 'namaz') {
            return view('prayer', $data + [
                'period' => $this->prayerTimeService->getCurrentPeriod($city),
                'districts' => app()->getLocale() === 'tr' ? $this->prayerTimeService->getDistricts($city) : [],
            ]);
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

    public function apiFridayTime(Request $request)
    {
        $city = $this->visitorCity->validCity($request->query('city', 'istanbul'));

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
}
