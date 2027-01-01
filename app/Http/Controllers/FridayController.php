<?php

namespace App\Http\Controllers;

use App\Services\CityLocator;
use App\Services\LocationService;
use App\Services\PrayerTimeService;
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

        $normalizedCity = $this->prayerTimeService->normalizeCity($city);
        $formattedCity = $this->prayerTimeService->formatCityName($city);
        $fridayTime = $this->prayerTimeService->getFridayTime($city);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($city);
        $weeklyTimes = $this->prayerTimeService->getWeeklyTimes($city);

        return view('home', [
            'city' => $formattedCity,
            'normalizedCity' => $normalizedCity,
            'fridayTime' => $fridayTime,
            'nextFriday' => $nextFriday,
            'weeklyTimes' => $weeklyTimes,
            'cities' => $this->prayerTimeService->getCityMapping(),
            'isFriday' => Carbon::now('Europe/Istanbul')->isFriday(),
            'autoLocate' => ! $selected && ! $remembered,
            'cityPoints' => $this->cityLocator->points(),
            'maxDistance' => CityLocator::MAX_DISTANCE_KM,
            'locale' => app()->getLocale(),
        ]);
    }

    public function city(Request $request)
    {
        $citySlug = $request->route('citySlug');
        $citySlug = str_replace(['-cuma-saati', '-friday-time'], '', $citySlug);
        $normalizedCity = $this->prayerTimeService->normalizeCity($citySlug);

        if (!$this->prayerTimeService->isValidCity($citySlug)) {
            abort(404);
        }

        $formattedCity = $this->prayerTimeService->formatCityName($citySlug);
        $fridayTime = $this->prayerTimeService->getFridayTime($citySlug);
        $nextFriday = $this->prayerTimeService->getNextFridayDateTime($citySlug);
        $weeklyTimes = $this->prayerTimeService->getWeeklyTimes($citySlug);
        $schemaDate = $nextFriday?->toIso8601String();

        return view('city', [
            'city' => $formattedCity,
            'normalizedCity' => $normalizedCity,
            'fridayTime' => $fridayTime,
            'nextFriday' => $nextFriday,
            'schemaDate' => $schemaDate,
            'weeklyTimes' => $weeklyTimes,
            'cities' => $this->prayerTimeService->getCityMapping(),
            'locale' => app()->getLocale(),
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
        $weeklyTimes = $this->prayerTimeService->getWeeklyTimes($city);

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
