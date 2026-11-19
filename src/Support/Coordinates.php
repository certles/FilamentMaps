<?php

namespace Certles\FilamentMaps\Support;

/**
 * Normalizes coordinate values coming from the database, forms or JavaScript
 * into one shape: ['lat' => float, 'lng' => float], or null when the value is
 * empty or invalid. A missing value is never turned into 0,0.
 */
final class Coordinates
{
    public const PRECISION = 7;

    /**
     * @return array{lat: float, lng: float}|null
     */
    public static function normalize(mixed $state): ?array
    {
        if ($state === null || $state === '' || $state === []) {
            return null;
        }

        if (is_string($state)) {
            $state = self::fromString($state);
        }

        if (is_object($state)) {
            $state = (array) $state;
        }

        if (! is_array($state)) {
            return null;
        }

        $lat = $state['lat'] ?? $state['latitude'] ?? null;
        $lng = $state['lng'] ?? $state['lon'] ?? $state['longitude'] ?? null;

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return [
            'lat' => round($lat, self::PRECISION),
            'lng' => round($lng, self::PRECISION),
        ];
    }

    /**
     * Accepts JSON ({"lat":..,"lng":..}) or "lat,lng".
     */
    private static function fromString(string $value): mixed
    {
        $value = trim($value);

        if (str_starts_with($value, '{')) {
            return json_decode($value, true);
        }

        $parts = array_map('trim', explode(',', $value));

        if (count($parts) !== 2) {
            return null;
        }

        return ['lat' => $parts[0], 'lng' => $parts[1]];
    }
}
