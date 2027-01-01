<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /** imsakiyem biçiminde ardışık günler */
    protected function imsakiyemDays(string $from, int $count, string $dhuhr = '13:10'): array
    {
        return ['success' => true, 'data' => array_map(fn (int $i): array => [
            'date' => Carbon::parse($from)->addDays($i)->format('Y-m-d').'T00:00:00.000Z',
            'times' => ['imsak' => '06:49', 'gunes' => '08:21', 'ogle' => $dhuhr, 'ikindi' => '15:29', 'aksam' => '17:50', 'yatsi' => '19:16'],
        ], range(0, $count - 1))];
    }

    protected function emushafDays(string $from, int $count, string $dhuhr = '13:11'): array
    {
        return array_map(fn (int $i): array => [
            'MiladiTarihKisa' => Carbon::parse($from)->addDays($i)->format('d.m.Y'),
            'Imsak' => '06:49', 'Gunes' => '08:21', 'Ogle' => $dhuhr, 'Ikindi' => '15:29', 'Aksam' => '17:50', 'Yatsi' => '19:16',
        ], range(0, $count - 1));
    }
}
