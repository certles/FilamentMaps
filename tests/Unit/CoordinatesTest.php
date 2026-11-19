<?php

use Certles\FilamentMaps\Rules\ValidCoordinates;
use Certles\FilamentMaps\Support\Coordinates;
use Illuminate\Support\Facades\Validator;

it('normalizes supported input shapes', function (mixed $input, ?array $expected) {
    expect(Coordinates::normalize($input))->toBe($expected);
})->with([
    'lat/lng array' => [['lat' => 52.2297, 'lng' => 21.0122], ['lat' => 52.2297, 'lng' => 21.0122]],
    'latitude/longitude array' => [['latitude' => '50.06', 'longitude' => '19.94'], ['lat' => 50.06, 'lng' => 19.94]],
    'lon key' => [['lat' => 1, 'lon' => 2], ['lat' => 1.0, 'lng' => 2.0]],
    'json string' => ['{"lat":10.5,"lng":-20.25}', ['lat' => 10.5, 'lng' => -20.25]],
    'comma string' => ['52.1, 21.2', ['lat' => 52.1, 'lng' => 21.2]],
    'object' => [(object) ['lat' => 0, 'lng' => 0], ['lat' => 0.0, 'lng' => 0.0]],
    'rounds to 7 decimals' => [['lat' => 52.123456789, 'lng' => 21.987654321], ['lat' => 52.1234568, 'lng' => 21.9876543]],
]);

it('returns null instead of inventing 0,0 for empty or invalid values', function (mixed $input) {
    expect(Coordinates::normalize($input))->toBeNull();
})->with([
    'null' => [null],
    'empty string' => [''],
    'empty array' => [[]],
    'missing longitude' => [['lat' => 52.2]],
    'empty parts' => [['lat' => '', 'lng' => '']],
    'text' => [['lat' => 'north', 'lng' => 'east']],
    'latitude out of range' => [['lat' => 91, 'lng' => 0]],
    'longitude out of range' => [['lat' => 0, 'lng' => -181]],
    'three parts' => ['1,2,3'],
    'number' => [42],
]);

it('validates coordinates and allows empty values', function (mixed $value, bool $passes) {
    $validator = Validator::make(['location' => $value], ['location' => [new ValidCoordinates]]);

    expect($validator->passes())->toBe($passes);
})->with([
    'valid' => [['lat' => 52.2, 'lng' => 21.0], true],
    'empty' => [null, true],
    'out of range' => [['lat' => 120, 'lng' => 21.0], false],
    'garbage' => [['lat' => 'x', 'lng' => 'y'], false],
]);
