<?php

namespace Tests\Feature;

use App\Services\PrayerTimeService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DistrictTest extends TestCase
{
    public function test_district_page_uses_its_own_times(): void
    {
        $this->travelTo(Carbon::parse('2027-01-04 10:00', 'Europe/Istanbul'));
        $gebze = config('districts.kocaeli.gebze.id');
        Http::fake([
            "ezanvakti.imsakiyem.com/api/prayer-times/{$gebze}/*" => Http::response($this->imsakiyemDays('2027-01-04', 31, '13:17')),
            'ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays('2027-01-04', 31)),
        ]);

        $this->get('/kocaeli-gebze-namaz-vakitleri')->assertOk()
            ->assertSee('Gebze Namaz Vakitleri')->assertSee('13:17')->assertDontSee('13:10')
            ->assertSee('8 Ocak cuma namazı')->assertSee('Kocaeli merkezle aynı dakikada')
            ->assertSee('<link rel="canonical" href="https://cumayanekadarkaldi.com/kocaeli-gebze-namaz-vakitleri">', false)
            ->assertSee('/kocaeli-darica-namaz-vakitleri');

        $this->get('/kocaeli-namaz-vakitleri')->assertOk()->assertSee('/kocaeli-gebze-namaz-vakitleri');
        $this->get('/samsun-19-mayis-namaz-vakitleri')->assertOk()->assertSee('19 Mayıs Namaz Vakitleri');
    }

    public function test_district_without_times_is_not_served_as_a_normal_page(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->get('/kocaeli-gebze-namaz-vakitleri')->assertStatus(503);
    }

    public function test_district_list_is_complete_and_in_the_sitemap(): void
    {
        $service = new PrayerTimeService;
        $sitemap = $this->get('/sitemap.xml')->getContent();
        $ids = array_values($service->getCityIds());

        foreach (array_keys($service->getCityMapping()) as $city) {
            $this->assertNotEmpty($service->getDistricts($city), $city);

            foreach ($service->getDistricts($city) as $key => $name) {
                $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $key);
                $this->assertStringNotContainsString('(', $name);
                $this->assertStringContainsString("/{$key}-namaz-vakitleri</loc>", $sitemap);
                $ids[] = $service->getCityId($key);
            }
        }

        $this->assertSame(count($ids), count(array_unique($ids)));
    }
}
