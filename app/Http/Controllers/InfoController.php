<?php

namespace App\Http\Controllers;

use App\Services\CityLocator;
use App\Services\PrayerTimeService;
use App\Services\VisitorCity;
use App\Support\IslamicCalendar;
use App\Support\SitePages;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class InfoController extends Controller
{
    private const KAABA = [21.4225, 39.8262];

    public function holyDays()
    {
        return view('holy-days', ['days' => IslamicCalendar::holyDays(), 'next' => IslamicCalendar::nextHolyDay()]);
    }

    public function qibla(Request $request, PrayerTimeService $prayerTimes, CityLocator $locator, VisitorCity $visitorCity)
    {
        $bearings = [];

        foreach ($prayerTimes->getCityMapping() as $slug => $name) {
            [$lat, $lng] = $locator->points()[$slug][0];
            $bearings[$name] = self::qiblaBearing($lat, $lng);
        }

        [$city, $autoLocate] = $visitorCity->resolve($request);

        return view('qibla', [
            'bearings' => $bearings,
            'kaaba' => self::KAABA,
            'city' => $prayerTimes->formatCityName($city),
            'normalizedCity' => $city,
            'cityBearing' => self::qiblaBearing(...$locator->points()[$city][0]),
            'cities' => $prayerTimes->getCityMapping(),
            'autoLocate' => $autoLocate,
            'pickerAction' => '/kible-yonu',
        ]);
    }

    /** Gerçek kuzeyden saat yönünde derece */
    public static function qiblaBearing(float $lat, float $lng): float
    {
        [$kLat, $kLng] = array_map(deg2rad(...), self::KAABA);
        $lat = deg2rad($lat);
        $diff = $kLng - deg2rad($lng);

        $bearing = rad2deg(atan2(sin($diff), cos($lat) * tan($kLat) - sin($lat) * cos($diff)));

        return round(fmod($bearing + 360, 360), 1);
    }

    public function guides()
    {
        return view('guides.index', ['guides' => config('site.guides')]);
    }

    public function guide(string $slug)
    {
        $guides = config('site.guides');
        abort_unless(isset($guides[$slug]), 404);

        return view("guides.{$slug}", ['slug' => $slug, 'guide' => $guides[$slug], 'guides' => $guides]);
    }

    public function api()
    {
        return view('api');
    }

    public function sitemap(PrayerTimeService $prayerTimes): Response
    {
        $groups = [SitePages::alternates(SitePages::home(...))];

        foreach (array_keys(SitePages::HUBS) as $type) {
            $groups[] = SitePages::alternates(fn (string $locale) => SitePages::hub($type, $locale));

            foreach (array_keys($prayerTimes->getCityMapping()) as $city) {
                $groups[] = SitePages::alternates(fn (string $locale) => SitePages::city($type, $city, $locale));
            }
        }

        foreach (array_keys($prayerTimes->getCityMapping()) as $city) {
            foreach (array_keys($prayerTimes->getDistricts($city)) as $district) {
                $groups[] = ['tr' => SitePages::city('namaz', $district, 'tr')];
            }
        }

        foreach (['/dini-gunler', '/kible-yonu', '/rehber', '/ucretsiz-api'] as $path) {
            $groups[] = ['tr' => $path];
        }

        foreach (array_keys(config('site.guides')) as $slug) {
            $groups[] = ['tr' => "/rehber/{$slug}"];
        }

        return response()->view('sitemap', ['groups' => $groups])->header('Content-Type', 'application/xml');
    }
}
