<?php

namespace Tests\Feature;

use App\Services\CityLocator;
use App\Services\PrayerTimeService;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocationTest extends TestCase
{
    private function fakeApis(array $extra): void
    {
        Http::fake($extra + ['ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays(now('Europe/Istanbul')->toDateString(), 31))]);
    }

    public function test_visitor_ip_comes_from_cloudflare_header_and_is_cached(): void
    {
        $this->fakeApis(['ipinfo.io/*' => Http::response(['country' => 'TR', 'region' => 'Izmir', 'city' => 'Bornova', 'loc' => '38.47,27.22'])]);

        $headers = ['CF-Connecting-IP' => '88.255.1.1'];
        $this->get('/', $headers)->assertViewHas('normalizedCity', 'izmir');
        $this->get('/', $headers)->assertViewHas('normalizedCity', 'izmir');

        $ipCalls = Http::recorded(fn ($request) => str_contains($request->url(), 'ipinfo.io'));
        $this->assertCount(1, $ipCalls);
        $this->assertStringContainsString('88.255.1.1', $ipCalls[0][0]->url());
    }

    public function test_district_name_resolves_to_its_province(): void
    {
        $this->fakeApis([
            'ipinfo.io/*' => Http::response('', 429),
            'ip-api.com/*' => Http::response(['countryCode' => 'TR', 'regionName' => '', 'city' => 'Alanya', 'lat' => 36.54, 'lon' => 32.0]),
        ]);

        $this->get('/', ['CF-Connecting-IP' => '88.255.1.2'])->assertViewHas('normalizedCity', 'antalya');
    }

    public function test_cloudflare_location_headers_need_no_lookup(): void
    {
        $this->fakeApis([]);

        $this->get('/', ['CF-IPCountry' => 'TR', 'CF-Region' => 'Konya', 'CF-IPCity' => 'Selcuklu'])
            ->assertOk()->assertViewHas('normalizedCity', 'konya');
    }

    public function test_chosen_city_is_remembered(): void
    {
        $this->fakeApis([]);

        $this->get('/?city=van')->assertCookie('city', 'van')->assertViewHas('autoLocate', false);
        $this->withCookie('city', 'van')->get('/')->assertViewHas('normalizedCity', 'van');
    }

    public function test_tabs_share_the_same_city(): void
    {
        $this->fakeApis([]);
        $konya = ['CF-IPCountry' => 'TR', 'CF-Region' => 'Konya'];

        foreach (['/', '/namaz-vakitleri', '/iftar-vakitleri', '/cuma-saatleri', '/kible-yonu', '/en/prayer-times'] as $path) {
            $this->get($path, $konya)->assertOk()->assertViewHas('normalizedCity', 'konya')->assertViewHas('autoLocate', true);
            $this->get($path.'?city=van', $konya)->assertCookie('city', 'van')->assertViewHas('normalizedCity', 'van');
        }

        $this->withCookie('city', 'van')->get('/iftar-vakitleri', $konya)
            ->assertViewHas('normalizedCity', 'van')->assertViewHas('autoLocate', false)
            ->assertSee('<link rel="canonical" href="https://cumayanekadarkaldi.com/iftar-vakitleri"', false)
            ->assertSee('/hakkari-iftar-vakti');
    }

    public function test_share_image_description_and_widget_noindex(): void
    {
        $this->fakeApis([]);

        $this->assertFileExists(public_path('og.png'));
        $this->get('/bursa-cuma-saati')
            ->assertSee('<meta property="og:image" content="https://cumayanekadarkaldi.com/og.png">', false)
            ->assertSee('30 günlük Diyanet namaz vakitleri');
        $this->get('/widget/bursa')->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_city_page_keeps_its_own_city_across_tabs(): void
    {
        $this->fakeApis([]);

        $this->withCookie('city', 'van')->get('/ankara-namaz-vakitleri')
            ->assertViewHas('normalizedCity', 'ankara')
            ->assertSee('<a href="/ankara-iftar-vakti" >İftar</a>', false);
    }

    #[DataProvider('places')]
    public function test_nearest_city(float $lat, float $lng, ?string $expected): void
    {
        $this->assertSame($expected, (new CityLocator)->nearest($lat, $lng));
    }

    public static function places(): array
    {
        return [
            'Kadıköy' => [40.99, 29.03, 'istanbul'],
            'Gebze' => [40.80, 29.43, 'kocaeli'],
            'Tarsus' => [36.92, 34.89, 'mersin'],
            'Bodrum' => [37.03, 27.43, 'mugla'],
            'Çankaya' => [39.90, 32.86, 'ankara'],
            'Çorlu' => [41.16, 27.80, 'tekirdag'],
            'Berlin' => [52.52, 13.40, null],
        ];
    }

    public function test_every_city_has_a_reference_point(): void
    {
        $this->assertEqualsCanonicalizing(
            array_keys((new PrayerTimeService)->getCityMapping()),
            array_keys((new CityLocator)->points()),
        );
    }
}
