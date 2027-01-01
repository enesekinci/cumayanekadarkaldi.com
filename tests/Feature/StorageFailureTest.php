<?php

namespace Tests\Feature;

use App\Services\ExpiredCacheCleaner;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class StorageFailureTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/cuma-'.bin2hex(random_bytes(6));
        mkdir($this->dir, 0555);
    }

    protected function tearDown(): void
    {
        rmdir($this->dir);

        parent::tearDown();
    }

    /** Disk dolduğunda ya da veritabanı kapandığında site açık kalmalı. */
    public function test_pages_open_when_disk_is_not_writable_and_database_is_down(): void
    {
        $this->travelTo(Carbon::parse('2027-01-04 10:00', 'Europe/Istanbul'));
        config([
            'cache.default' => 'failover',
            'cache.stores.file.path' => $this->dir.'/cache',
            'cache.stores.file.lock_path' => $this->dir.'/cache',
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['single'],
            'logging.channels.single.path' => $this->dir.'/logs/laravel.log',
            'database.default' => 'pgsql',
            'database.connections.pgsql.port' => 1,
        ]);
        Cache::forgetDriver(['failover', 'file', 'array']);
        Log::forgetChannel('stack');
        Log::forgetChannel('single');
        Http::fake([
            'ezanvakti.imsakiyem.com/*' => Http::response($this->imsakiyemDays('2027-01-04', 31)),
            '*' => Http::response('', 500),
        ]);

        foreach (['/', '/bursa-cuma-saati', '/namaz-vakitleri', '/widget/bursa', '/api/v1/times?city=bursa'] as $url) {
            $this->get($url, ['CF-Connecting-IP' => '78.160.1.1'])->assertOk();
        }
    }

    public function test_only_expired_cache_files_are_deleted(): void
    {
        chmod($this->dir, 0755);
        config(['cache.stores.file.path' => $this->dir, 'cache.stores.file.lock_path' => $this->dir]);
        Cache::forgetDriver('file');
        $cache = Cache::store('file');
        $cache->put('kisa', 'a', 60);
        $cache->put('uzun', 'b', 3600);
        $cache->forever('kalici', 'c');

        $this->travel(2)->minutes();

        $this->assertSame(1, (new ExpiredCacheCleaner)->clean());
        $this->assertSame('b', $cache->get('uzun'));
        $this->assertSame('c', $cache->get('kalici'));

        File::cleanDirectory($this->dir);
    }
}
