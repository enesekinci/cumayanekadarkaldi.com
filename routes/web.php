<?php

use App\Http\Controllers\FridayController;
use App\Http\Controllers\InfoController;
use App\Support\SitePages;
use Illuminate\Support\Facades\Route;

Route::get('/', [FridayController::class, 'home'])->name('home');
Route::get('/api/friday-time', [FridayController::class, 'apiFridayTime'])->name('api.friday-time');
Route::get('/widget/{city}', [FridayController::class, 'widget'])->name('widget');

Route::get('/dini-gunler', [InfoController::class, 'holyDays'])->name('holy-days');
Route::get('/kible-yonu', [InfoController::class, 'qibla'])->name('qibla');
Route::get('/rehber', [InfoController::class, 'guides'])->name('guides');
Route::get('/rehber/{slug}', [InfoController::class, 'guide'])->name('guide');
Route::get('/ucretsiz-api', [InfoController::class, 'api'])->name('api-docs');
Route::get('/sitemap.xml', [InfoController::class, 'sitemap'])->name('sitemap');

foreach (SitePages::HUBS as $type => $slugs) {
    Route::get('/'.$slugs['tr'], [FridayController::class, 'hub'])->defaults('type', $type)->name("hub.{$type}");
}

Route::get('/{citySlug}', [FridayController::class, 'city'])
    ->where('citySlug', SitePages::citySlugPattern('tr'))
    ->name('city');

Route::prefix('{locale}')->where(['locale' => 'en|tr'])->group(function () {
    Route::get('/', [FridayController::class, 'home'])->name('locale.home');
    Route::get('/api/friday-time', [FridayController::class, 'apiFridayTime'])->name('locale.api.friday-time');
    Route::get('/widget/{city}', [FridayController::class, 'widget'])->name('locale.widget');

    foreach (SitePages::HUBS as $type => $slugs) {
        Route::get('/'.$slugs['en'], [FridayController::class, 'hub'])->defaults('type', $type)->name("locale.hub.{$type}");
    }

    Route::get('/{citySlug}', [FridayController::class, 'city'])
        ->where('citySlug', SitePages::citySlugPattern('en'))
        ->name('locale.city');
});
