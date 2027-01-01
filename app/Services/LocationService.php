<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LocationService
{
    public const FALLBACK_CITY = 'istanbul';

    private const FOUND_TTL = 604800; // 7 gün

    private const FAILED_TTL = 600; // 10 dakika

    private const TIMEOUT = 2;

    public function __construct(
        private PrayerTimeService $prayerTimeService,
        private CityLocator $cityLocator,
    ) {}

    /** Ziyaretçinin ilini (slug) döndürür; bulunamazsa İstanbul. */
    public function detectCity(): string
    {
        $city = $this->detectViaCloudflareHeaders();

        if ($city) {
            return $city;
        }

        $ip = $this->getClientIp();

        if (! $ip) {
            return self::FALLBACK_CITY;
        }

        $cacheKey = 'ip_city_'.hash('sha256', $ip);
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        $city = $this->lookup($ip);
        Cache::put($cacheKey, $city ?? self::FALLBACK_CITY, $city ? self::FOUND_TTL : self::FAILED_TTL);

        if (random_int(1, 500) === 1) {
            app()->terminating(fn () => app(ExpiredCacheCleaner::class)->clean());
        }

        return $city ?? self::FALLBACK_CITY;
    }

    /**
     * Site Cloudflare arkasında: $request->ip() Cloudflare sunucusunun adresidir,
     * ziyaretçinin gerçek adresi CF-Connecting-IP başlığında gelir.
     */
    public function getClientIp(): ?string
    {
        foreach ([request()->header('CF-Connecting-IP'), request()->ip()] as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }

        return null;
    }

    /** Cloudflare'de "Add visitor location headers" açıksa dış servise gerek kalmaz. */
    private function detectViaCloudflareHeaders(): ?string
    {
        $request = request();

        if ($request->header('CF-IPCountry') !== 'TR') {
            return null;
        }

        return $this->resolve(
            [$request->header('CF-Region'), $request->header('CF-IPCity')],
            $request->header('CF-IPLatitude'),
            $request->header('CF-IPLongitude'),
        );
    }

    private function lookup(string $ip): ?string
    {
        $providers = [
            'ipinfo' => ["https://ipinfo.io/{$ip}/json", function (array $r): array {
                [$lat, $lng] = array_pad(explode(',', $r['loc'] ?? ''), 2, null);

                return [$r['country'] ?? null, [$r['region'] ?? null, $r['city'] ?? null], $lat, $lng];
            }],
            'ip-api' => ["http://ip-api.com/json/{$ip}?fields=status,countryCode,regionName,city,lat,lon", fn (array $r): array => [
                $r['countryCode'] ?? null, [$r['regionName'] ?? null, $r['city'] ?? null], $r['lat'] ?? null, $r['lon'] ?? null,
            ]],
            'ipapi.co' => ["https://ipapi.co/{$ip}/json/", fn (array $r): array => [
                $r['country_code'] ?? null, [$r['region'] ?? null, $r['city'] ?? null], $r['latitude'] ?? null, $r['longitude'] ?? null,
            ]],
        ];

        foreach ($providers as $name => [$url, $parse]) {
            try {
                $response = Http::timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)->acceptJson()->get($url);

                if (! $response->successful()) {
                    Log::warning('Location provider failed', ['provider' => $name, 'status' => $response->status()]);

                    continue;
                }

                [$country, $names, $lat, $lng] = $parse((array) $response->json());
            } catch (Throwable $e) {
                Log::warning('Location provider error', ['provider' => $name, 'error' => $e::class]);

                continue;
            }

            if ($country && $country !== 'TR') {
                return null; // Yurt dışı: diğer servislere sormanın anlamı yok.
            }

            if ($country && $city = $this->resolve($names, $lat, $lng)) {
                return $city;
            }
        }

        return null;
    }

    /** @param list<?string> $names İl adı, sonra ilçe/şehir adı */
    private function resolve(array $names, mixed $lat, mixed $lng): ?string
    {
        foreach ($names as $name) {
            if ($name && $this->prayerTimeService->isValidCity($name)) {
                return $this->prayerTimeService->normalizeCity($name);
            }
        }

        if (is_numeric($lat) && is_numeric($lng)) {
            return $this->cityLocator->nearest((float) $lat, (float) $lng);
        }

        return null;
    }
}
