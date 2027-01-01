<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Ziyaretçinin şehrini bütün sayfalar için tek yerden belirler. */
class VisitorCity
{
    public function __construct(
        private PrayerTimeService $prayerTimeService,
        private LocationService $locationService,
    ) {}

    /**
     * Öncelik: seçilen şehir > önceki seçim > IP'den tahmin
     *
     * @return array{0: string, 1: bool} İl ve tarayıcı konumunun sorulup sorulmayacağı
     */
    public function resolve(Request $request): array
    {
        if ($selected = $this->validCity($request->query('city'))) {
            Cookie::queue('city', $selected, 60 * 24 * 30);

            return [$selected, false];
        }

        if ($remembered = $this->validCity($request->cookie('city'))) {
            return [$remembered, false];
        }

        return [$this->locationService->detectCity(), true];
    }

    public function validCity(mixed $city): ?string
    {
        return is_string($city) && $this->prayerTimeService->isValidCity($city)
            ? $this->prayerTimeService->normalizeCity($city)
            : null;
    }
}
