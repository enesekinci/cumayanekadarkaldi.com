<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrayerTimeSourceTest extends TestCase
{
    private const URL = '/api/friday-time?city=istanbul';

    private function at(string $time): void
    {
        $this->travelTo(Carbon::parse($time, 'Europe/Istanbul'));
    }

    public function test_friday_in_the_next_month_is_found(): void
    {
        $this->at('2027-01-30 10:00');
        Http::fake(['ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays('2027-01-30', 31))]);

        $this->getJson(self::URL)->assertOk()->assertJson(['next_friday' => '2027-02-05 13:10:00']);
    }

    public function test_second_source_is_used_when_first_fails_or_returns_old_month(): void
    {
        $this->at('2027-01-01 10:00');
        Http::fake([
            'ezanvakti.imsakiyem.com/*' => Http::sequence()
                ->push('', 500)
                ->push($this->imsakiyemDays('2026-12-01', 31)),
            'ezanvakti.emushaf.net/*' => Http::response($this->emushafDays('2026-12-28', 32)),
        ]);

        $this->getJson(self::URL)->assertOk()->assertJson(['friday_time' => '13:11']);
        $this->getJson('/api/friday-time?city=izmir')->assertOk()->assertJson(['friday_time' => '13:11']);
    }

    public function test_failure_is_not_cached_as_empty_and_recovers(): void
    {
        $this->at('2027-01-01 10:00');
        $up = false;
        Http::fake(function () use (&$up) {
            return $up ? Http::response($this->imsakiyemDays('2027-01-01', 31)) : Http::response('', 500);
        });

        $this->getJson(self::URL)->assertStatus(503);
        $up = true;
        $this->at('2027-01-01 10:06');
        $this->getJson(self::URL)->assertOk()->assertJson(['friday_time' => '13:10']);
    }

    public function test_stored_days_are_used_while_the_sources_are_down(): void
    {
        $this->at('2027-01-01 10:00');
        $up = true;
        Http::fake(function () use (&$up) {
            return $up ? Http::response($this->imsakiyemDays('2027-01-01', 31)) : Http::response('', 500);
        });
        $this->getJson(self::URL)->assertOk();

        $up = false;
        $this->at('2027-01-25 10:00');
        $this->getJson(self::URL)->assertOk()->assertJson(['next_friday' => '2027-01-29 13:10:00']);
    }

    public function test_moves_to_next_week_an_hour_after_friday_prayer(): void
    {
        Http::fake(['ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays('2027-01-01', 31))]);

        $this->at('2027-01-01 13:30');
        $this->getJson(self::URL)->assertJson(['next_friday' => '2027-01-01 13:10:00']);
        $this->at('2027-01-01 14:11');
        $this->getJson(self::URL)->assertJson(['next_friday' => '2027-01-08 13:10:00']);
    }

    public function test_api_rejects_unknown_city(): void
    {
        $this->getJson('/api/friday-time?city=atlantis')->assertNotFound();
        $this->getJson('/api/friday-time?city[]=x')->assertNotFound();
    }

    public function test_day_names_follow_the_page_language(): void
    {
        $this->at('2027-01-01 10:00');
        Http::fake(['ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays('2027-01-01', 31))]);

        $this->get('/en/bursa-friday-time')->assertSee('Friday</td>', false);
        $this->get('/bursa-cuma-saati')->assertSee('Cuma</td>', false)->assertDontSee('Friday</td>', false);
    }
}
