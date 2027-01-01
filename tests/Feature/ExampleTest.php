<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_page_still_loads_when_every_api_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->get('/')->assertStatus(200);
    }
}
