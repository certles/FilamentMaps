<?php

use Certles\FilamentMaps\Geocoding\FakeGeocoder;
use Certles\FilamentMaps\Geocoding\Geocoder;
use Certles\FilamentMaps\Geocoding\GeocodingResult;
use Certles\FilamentMaps\Tests\Fixtures\AdvancedForm;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    $this->geocoder = new FakeGeocoder([
        new GeocodingResult('Main Square, Rynek Główny, 31-042 Kraków, Poland', 'Rynek Główny, 31-042 Kraków, Poland', 50.0617, 19.9373),
        new GeocodingResult('Palace of Culture and Science, Plac Defilad 1, 00-110 Warsaw, Poland', 'Plac Defilad 1, 00-110 Warsaw, Poland', 52.2317657, 21.0057979),
    ]);

    app()->instance(Geocoder::class, $this->geocoder);
    RateLimiter::clear('filament-maps:geocoding:127.0.0.1');
});

function callField($test, string $field, string $method, array $arguments)
{
    return $test->call('callSchemaComponentMethod', $test->instance()->fieldKey($field), $method, $arguments);
}

it('searches addresses through the exposed field method', function () {
    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'searchAddress', ['query' => 'kraków', 'lat' => 52.2, 'lng' => 21.0])
        ->assertReturned(fn (array $response) => $response['error'] === null
            && count($response['results']) === 1
            && $response['results'][0]['address'] === 'Rynek Główny, 31-042 Kraków, Poland'
            && $response['results'][0]['lat'] === 50.0617);
});

it('ignores queries shorter than 3 characters without calling the provider', function () {
    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'searchAddress', ['query' => ' kr '])
        ->assertReturned(['results' => [], 'error' => null]);

    expect($this->geocoder->requests)->toBe([]);
});

it('reverse geocodes a point', function () {
    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'reverseGeocode', ['lat' => 52.2318, 'lng' => 21.006])
        ->assertReturned(fn (array $response) => $response['results'][0]['address'] === 'Plac Defilad 1, 00-110 Warsaw, Poland');
});

it('rejects coordinates out of range without calling the provider', function () {
    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'reverseGeocode', ['lat' => 120, 'lng' => 21])
        ->assertReturned(['results' => [], 'error' => null]);

    expect($this->geocoder->requests)->toBe([]);
});

it('reports provider failures as unavailable instead of throwing', function () {
    app()->instance(Geocoder::class, new FakeGeocoder([], failing: true));

    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'searchAddress', ['query' => 'Kraków'])
        ->assertReturned(['results' => [], 'error' => 'unavailable']);
});

it('rate limits geocoding per user', function () {
    config()->set('filament-maps.geocoding.rate_limit', 2);

    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'searchAddress', ['query' => 'Kraków'])->assertReturned(fn ($r) => $r['error'] === null);
    callField($test, 'location', 'searchAddress', ['query' => 'Kraków'])->assertReturned(fn ($r) => $r['error'] === null);
    callField($test, 'location', 'searchAddress', ['query' => 'Kraków'])->assertReturned(['results' => [], 'error' => 'rate_limited']);

    expect($this->geocoder->requests)->toHaveCount(2);
});

it('only exposes the geocoding methods', function () {
    $test = Livewire::test(AdvancedForm::class);

    callField($test, 'location', 'getAddressField', [])->assertReturned(null);
});

it('normalizes and saves drawn shapes', function () {
    Livewire::test(AdvancedForm::class)
        ->set('data.area', ['type' => 'FeatureCollection', 'features' => [
            ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Point', 'coordinates' => [19.93731234567, 50.0617]]],
        ]])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved.area.features.0.geometry.coordinates', [19.9373123, 50.0617]);
});

it('limits the number of shapes', function () {
    $point = ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Point', 'coordinates' => [19.9, 50.0]]];

    Livewire::test(AdvancedForm::class)
        ->set('data.area', ['type' => 'FeatureCollection', 'features' => [$point, $point, $point]])
        ->call('save')
        ->assertHasErrors(['data.area']);
});

it('renders the geocoding and drawing fields with their assets', function () {
    Livewire::test(AdvancedForm::class)
        ->assertSeeHtml('locationPickerComponent(')
        ->assertSeeHtml('geoJsonMapComponent(')
        ->assertSeeHtml('certles/filament-maps/components/location-picker.js')
        ->assertSeeHtml('certles/filament-maps/components/geojson-map.js')
        ->assertSeeHtml('\u0022addressField\u0022:\u0022address\u0022');
});
