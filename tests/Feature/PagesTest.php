<?php

namespace Tests\Feature;

use App\Http\Controllers\InfoController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    private function at(string $time): void
    {
        $this->travelTo(Carbon::parse($time, 'Europe/Istanbul'));
        Http::fake(['ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays(substr($time, 0, 10), 76))]);
    }

    /** Vakitler: 06:49 08:21 13:10 15:29 17:50 19:16 */
    #[DataProvider('moments')]
    public function test_home_countdown_follows_the_time_of_day(string $time, string $see, ?string $dontSee = null): void
    {
        $this->at($time);
        $response = $this->get('/?city=istanbul')->assertOk()->assertSee($see);

        if ($dontSee) {
            $response->assertDontSee($dontSee);
        }
    }

    public static function moments(): array
    {
        $friday = 'Cuma vaktinin girmesine kalan süre';

        return [
            'cuma, vakit girmedi' => ['2027-01-01 09:00', $friday],
            'cuma, vakit girdi' => ['2027-01-01 13:11', 'Öğle vaktinin çıkmasına, İkindi vaktinin girmesine', $friday],
            'perşembe' => ['2027-01-07 16:00', 'İkindi vaktinin çıkmasına, Akşam vaktinin girmesine', $friday],
            'sabah vakti' => ['2027-01-06 07:00', 'güneşin doğmasına'],
            'kuşluk' => ['2027-01-06 10:00', 'Öğle vaktinin girmesine kalan süre', 'Şu an'],
            'yatsıdan sonra' => ['2027-01-06 23:00', 'Yatsı vaktinin çıkmasına, İmsak vaktinin girmesine'],
            'imsaktan önce' => ['2027-01-06 03:00', 'Yatsı vaktinin çıkmasına, İmsak vaktinin girmesine'],
            'ramazan iftar' => ['2027-02-09 16:00', 'İftara kalan süre'],
            'ramazan sahur' => ['2027-02-09 23:00', 'Sahurun bitmesine'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_loads_with_its_canonical(string $path, string $see): void
    {
        $this->at('2027-01-06 10:00');
        $this->get($path)->assertOk()->assertSee($see)
            ->assertSee('<link rel="canonical" href="https://cumayanekadarkaldi.com'.$path.'">', false);
    }

    public static function pages(): array
    {
        $pages = [
            ['/istanbul-namaz-vakitleri', 'İstanbul Namaz Vakitleri'], ['/en/istanbul-prayer-times', 'İstanbul Prayer Times'],
            ['/van-iftar-vakti', 'Van Ramazan İmsakiyesi'], ['/en/van-iftar-time', 'Ramadan begins on 8 February 2027'],
            ['/namaz-vakitleri', 'İllere Göre Namaz Vakitleri'], ['/kible-yonu', 'İstanbul için kıble açısı'], ['/iftar-vakitleri', 'İmsakiye'], ['/cuma-saatleri', 'Cuma Saatleri'],
            ['/en/prayer-times', 'Prayer Times by City'], ['/dini-gunler', 'Berat Kandili'], ['/kible-yonu', 'Kıble Yönü'],
            ['/rehber', 'İbadet Rehberi'], ['/ucretsiz-api', 'Ücretsiz Namaz Vakitleri API'],
        ];

        foreach (array_keys((require __DIR__.'/../../config/site.php')['guides']) as $slug) {
            $pages[] = ["/rehber/{$slug}", 'Alo 190'];
        }

        return array_combine(array_column($pages, 0), $pages);
    }

    public function test_ramadan_table_covers_the_whole_month(): void
    {
        $this->at('2027-01-06 10:00');
        $this->get('/van-iftar-vakti')->assertViewHas('ramadanDays', fn (array $days) => count($days) === 29);
    }

    public function test_pages_link_their_other_language(): void
    {
        $this->at('2027-01-06 10:00');
        $this->get('/van-iftar-vakti')
            ->assertSee('hreflang="en" href="https://cumayanekadarkaldi.com/en/van-iftar-time"', false);
        $this->get('/rehber/yok')->assertNotFound();
        $this->get('/atlantis-namaz-vakitleri')->assertNotFound();
        $this->get('/kocaeli-atlantis-namaz-vakitleri')->assertNotFound();
        $this->get('/kocaeli-gebze-iftar-vakti')->assertNotFound();
        $this->get('/en/kocaeli-gebze-prayer-times')->assertNotFound();
        $this->get('/widget/kocaeli-gebze')->assertNotFound();
        $this->getJson('/api/v1/times?city=kocaeli-gebze')->assertNotFound();
    }

    public function test_sitemap_is_valid_and_complete(): void
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());

        // (ana sayfa + 3 liste + 81x3 il) x 2 dil + 4 sayfa + 6 rehber + 788 ilçe
        $this->assertCount((1 + 3 + 243) * 2 + 10 + 788, $xml->url);
        $this->assertSame('https://cumayanekadarkaldi.com', (string) $xml->url[0]->loc);
    }

    public function test_qibla_bearing(): void
    {
        $this->assertEqualsWithDelta(151.6, InfoController::qiblaBearing(41.01, 28.97), 0.5);
        $this->assertEqualsWithDelta(119, InfoController::qiblaBearing(51.5, -0.13), 0.5);
    }

    public function test_public_api_returns_times_with_attribution(): void
    {
        $this->at('2027-01-06 10:00');

        $this->getJson('/api/v1/times?city=istanbul&days=3', ['Origin' => 'https://example.com'])->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonCount(3, 'days')
            ->assertJsonPath('days.0.maghrib', '17:50')
            ->assertJsonPath('attribution.required', true)
            ->assertJsonPath('attribution.url', 'https://cumayanekadarkaldi.com/istanbul-namaz-vakitleri');

        $this->getJson('/api/v1/times?city=istanbul&days=999')->assertJsonCount(30, 'days');
        $this->getJson('/api/v1/times')->assertNotFound();
        $this->getJson('/api/v1/cities')->assertOk()->assertJsonCount(81, 'cities');
    }

    public function test_public_api_limits_each_visitor_separately(): void
    {
        foreach (range(1, 60) as $i) {
            $this->getJson('/api/v1/cities', ['CF-Connecting-IP' => '88.255.1.1'])->assertOk();
        }

        $this->getJson('/api/v1/cities', ['CF-Connecting-IP' => '88.255.1.1'])->assertTooManyRequests();
        $this->getJson('/api/v1/cities', ['CF-Connecting-IP' => '88.255.1.2'])->assertOk();
    }
}
