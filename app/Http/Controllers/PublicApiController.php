<?php

namespace App\Http\Controllers;

use App\Services\PrayerTimeService;
use App\Support\SitePages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicApiController extends Controller
{
    private const MAX_DAYS = 30;

    public function __construct(private PrayerTimeService $prayerTimes)
    {
        app()->setLocale('tr');
    }

    public function cities(): JsonResponse
    {
        $cities = [];

        foreach ($this->prayerTimes->getCityMapping() as $slug => $name) {
            $cities[] = ['slug' => $slug, 'name' => $name];
        }

        return $this->respond(['cities' => $cities], config('site.url'), 86400);
    }

    public function times(Request $request): JsonResponse
    {
        $city = $request->query('city');

        if (! is_string($city) || ! $this->prayerTimes->isValidCity($city)) {
            return response()->json(['error' => 'invalid_city', 'cities' => SitePages::absolute('/api/v1/cities')], 404);
        }

        $city = $this->prayerTimes->normalizeCity($city);
        $count = is_numeric($request->query('days')) ? (int) $request->query('days') : 7;
        $days = array_slice($this->prayerTimes->getWeeklyTimes($city), 0, max(1, min(self::MAX_DAYS, $count)));

        if (! $days) {
            return response()->json(['error' => 'times_unavailable'], 503, ['Retry-After' => 300]);
        }

        return $this->respond([
            'city' => ['slug' => $city, 'name' => $this->prayerTimes->formatCityName($city)],
            'timezone' => 'Europe/Istanbul',
            'next_friday' => $this->prayerTimes->getNextFridayDateTime($city)?->toIso8601String(),
            'days' => $days,
        ], SitePages::absolute(SitePages::city('namaz', $city, 'tr')), 300);
    }

    private function respond(array $data, string $link, int $maxAge): JsonResponse
    {
        $host = parse_url(config('site.url'), PHP_URL_HOST);

        return response()->json($data + ['attribution' => [
            'required' => true,
            'url' => $link,
            'html' => '<a href="'.$link.'">Namaz vakitleri: '.$host.'</a>',
            'terms' => SitePages::absolute('/ucretsiz-api'),
        ]], 200, ['Cache-Control' => "public, max-age={$maxAge}"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
