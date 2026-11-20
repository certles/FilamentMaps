<?php

use Certles\FilamentMaps\Rules\ValidGeoJson;
use Certles\FilamentMaps\Support\GeoJson;
use Illuminate\Support\Facades\Validator;

function square(float $lng = 21.0, float $lat = 52.2, float $size = 0.01): array
{
    return [[[$lng, $lat], [$lng + $size, $lat], [$lng + $size, $lat + $size], [$lng, $lat + $size], [$lng, $lat]]];
}

it('wraps a bare geometry and a single feature into a FeatureCollection', function () {
    expect(GeoJson::normalize(['type' => 'Polygon', 'coordinates' => square()]))
        ->toMatchArray(['type' => 'FeatureCollection'])
        ->and(GeoJson::normalize(['type' => 'Feature', 'properties' => ['name' => 'A'], 'geometry' => ['type' => 'Point', 'coordinates' => [21, 52]]])['features'][0]['properties'])
        ->toBe(['name' => 'A']);
});

it('rounds coordinates to 7 decimals', function () {
    $collection = GeoJson::normalize('{"type":"Point","coordinates":[21.123456789,52.987654321]}');

    expect($collection['features'][0]['geometry']['coordinates'])->toBe([21.1234568, 52.9876543]);
});

it('returns null for empty values and an empty collection', function (mixed $value) {
    expect(GeoJson::normalize($value))->toBeNull();
})->with([[null], [''], [[]], [['type' => 'FeatureCollection', 'features' => []]]]);

it('rejects invalid GeoJSON', function (mixed $value) {
    expect(GeoJson::isValid($value))->toBeFalse();
})->with([
    'not json' => ['{nope'],
    'no type' => [['coordinates' => [1, 2]]],
    'unsupported type' => [['type' => 'GeometryCollection', 'geometries' => []]],
    'open ring' => [['type' => 'Polygon', 'coordinates' => [[[0, 0], [1, 0], [1, 1], [0, 1]]]]],
    'line with one point' => [['type' => 'LineString', 'coordinates' => [[0, 0]]]],
    'latitude out of range' => [['type' => 'Point', 'coordinates' => [0, 95]]],
    'text coordinates' => [['type' => 'Point', 'coordinates' => ['a', 'b']]],
    'feature without geometry' => [['type' => 'FeatureCollection', 'features' => [['type' => 'Feature']]]],
]);

it('validates the number of shapes', function () {
    $two = ['type' => 'FeatureCollection', 'features' => [
        ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [21, 52]]],
        ['type' => 'Feature', 'geometry' => ['type' => 'Polygon', 'coordinates' => square()]],
    ]];

    expect(Validator::make(['area' => $two], ['area' => [new ValidGeoJson(2)]])->passes())->toBeTrue()
        ->and(Validator::make(['area' => $two], ['area' => [new ValidGeoJson(fn () => 1)]])->passes())->toBeFalse()
        ->and(Validator::make(['area' => null], ['area' => [new ValidGeoJson(1)]])->passes())->toBeTrue();
});
