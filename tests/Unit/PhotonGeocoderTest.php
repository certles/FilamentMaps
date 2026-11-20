<?php

use Certles\FilamentMaps\Geocoding\CachedGeocoder;
use Certles\FilamentMaps\Geocoding\GeocodingException;
use Certles\FilamentMaps\Geocoding\PhotonGeocoder;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function photon(): PhotonGeocoder
{
    return new PhotonGeocoder(app(Factory::class), 'https://photon.example.test', userAgent: 'Tests (Filament Maps)');
}

it('maps a real search response to results', function () {
    Http::fake(['photon.example.test/api/*' => Http::response(photonFixture('search-palace-of-culture'))]);

    $results = photon()->search('Pałac Kultury Warszawa', 'en');

    expect($results)->toHaveCount(2)
        ->and($results[0]->label)->toBe('Palace of Culture and Science, Plac Defilad 1, 00-110 Warsaw, Poland')
        ->and($results[0]->address)->toBe('Plac Defilad 1, 00-110 Warsaw, Poland')
        ->and($results[0]->latitude)->toBe(52.2317657)
        ->and($results[0]->longitude)->toBe(21.0057979)
        // extent = [west, north, east, south]
        ->and($results[0]->bounds)->toBe(['south' => 52.2304141, 'west' => 21.0043177, 'north' => 52.2331217, 'east' => 21.0080405])
        ->and($results[1]->bounds)->toBeNull();

    Http::assertSent(fn (Request $request) => $request['q'] === 'Pałac Kultury Warszawa'
        && $request['lang'] === 'en'
        && $request->hasHeader('User-Agent', 'Tests (Filament Maps)'));
});

it('maps a real reverse response to an address without the place name', function () {
    Http::fake(['photon.example.test/reverse*' => Http::response(photonFixture('reverse-plac-defilad'))]);

    $result = photon()->reverse(52.2318, 21.006, 'en');

    expect($result->address)->toBe('Plac Defilad 1, 00-901 Warsaw, Poland')
        ->and($result->label)->toBe('Związek Powiatów Polskich, Plac Defilad 1, 00-901 Warsaw, Poland');
});

it('falls back to local names for languages the instance does not support', function (?string $locale, string $expected) {
    expect(photon()->language($locale))->toBe($expected);
})->with([
    ['pl', 'default'],
    ['pl_PL', 'default'],
    ['en_US', 'en'],
    ['de-AT', 'de'],
    ['fr', 'fr'],
    [null, 'default'],
]);

it('sends a supported language for a Polish app locale', function () {
    Http::fake(['photon.example.test/api/*' => Http::response(photonFixture('search-palace-of-culture'))]);

    photon()->search('Rynek Główny Kraków', 'pl');

    Http::assertSent(fn (Request $request) => $request['lang'] === 'default');
});

it('throws on provider errors such as the real unsupported-language response', function () {
    Http::fake(['photon.example.test/*' => Http::response(photonFixture('error-unsupported-language'), 400)]);

    photon()->search('Rynek Główny Kraków', 'en');
})->throws(GeocodingException::class);

it('passes the map centre as a location bias', function () {
    Http::fake(['photon.example.test/api/*' => Http::response(['type' => 'FeatureCollection', 'features' => []])]);

    expect(photon()->search('Plac', null, 52.123456, 21.987654))->toBe([]);

    Http::assertSent(fn (Request $request) => $request['lat'] == 52.12346 && $request['lon'] == 21.98765);
});

it('caches results and does not cache failures', function () {
    Http::fakeSequence('photon.example.test/*')
        ->pushStatus(500)
        ->push(photonFixture('search-palace-of-culture'))
        ->push(['type' => 'FeatureCollection', 'features' => []]);

    $geocoder = new CachedGeocoder(photon(), Cache::store('array'));

    expect(fn () => $geocoder->search('Palace', 'en'))->toThrow(GeocodingException::class);
    expect($geocoder->search('Palace', 'en'))->toHaveCount(2);
    expect($geocoder->search('palace', 'en'))->toHaveCount(2);

    Http::assertSentCount(2);
});
