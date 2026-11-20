<?php

namespace Certles\FilamentMaps\Support;

use InvalidArgumentException;

/**
 * Normalizes GeoJSON into a FeatureCollection with coordinates rounded to
 * 7 decimals, or null when there is nothing to store. Accepts a
 * FeatureCollection, a single Feature or a bare geometry, as an array or JSON.
 */
final class GeoJson
{
    public const PRECISION = 7;

    public const GEOMETRY_TYPES = ['Point', 'MultiPoint', 'LineString', 'MultiLineString', 'Polygon', 'MultiPolygon'];

    /**
     * @return array{type: 'FeatureCollection', features: list<array<string, mixed>>}|null
     */
    public static function normalize(mixed $value): ?array
    {
        try {
            return self::parse($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function isValid(mixed $value): bool
    {
        try {
            self::parse($value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public static function featureCount(mixed $value): int
    {
        return count(self::normalize($value)['features'] ?? []);
    }

    /**
     * @return array{type: 'FeatureCollection', features: list<array<string, mixed>>}|null
     *
     * @throws InvalidArgumentException
     */
    public static function parse(mixed $value): ?array
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if (is_string($value)) {
            $value = json_decode($value, true);

            if (! is_array($value)) {
                throw new InvalidArgumentException('Invalid JSON.');
            }
        }

        if (is_object($value)) {
            $value = json_decode(json_encode($value), true);
        }

        if (! is_array($value) || ! isset($value['type'])) {
            throw new InvalidArgumentException('Missing GeoJSON type.');
        }

        $features = match ($value['type']) {
            'FeatureCollection' => is_array($value['features'] ?? null) ? $value['features'] : throw new InvalidArgumentException('Missing features.'),
            'Feature' => [$value],
            default => [['type' => 'Feature', 'properties' => [], 'geometry' => $value]],
        };

        $normalized = [];

        foreach (array_values($features) as $feature) {
            $normalized[] = self::feature($feature);
        }

        return $normalized === [] ? null : ['type' => 'FeatureCollection', 'features' => $normalized];
    }

    /**
     * @return array<string, mixed>
     */
    private static function feature(mixed $feature): array
    {
        if (! is_array($feature) || ($feature['type'] ?? null) !== 'Feature' || ! is_array($feature['geometry'] ?? null)) {
            throw new InvalidArgumentException('Invalid feature.');
        }

        $geometry = $feature['geometry'];
        $type = $geometry['type'] ?? null;

        if (! in_array($type, self::GEOMETRY_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported geometry type.');
        }

        return [
            'type' => 'Feature',
            'properties' => is_array($feature['properties'] ?? null) ? $feature['properties'] : [],
            'geometry' => [
                'type' => $type,
                'coordinates' => self::coordinates($type, $geometry['coordinates'] ?? null),
            ],
        ];
    }

    private static function coordinates(string $type, mixed $coordinates): array
    {
        return match ($type) {
            'Point' => self::position($coordinates),
            'MultiPoint' => self::list($coordinates, self::position(...), 1),
            'LineString' => self::line($coordinates),
            'MultiLineString' => self::list($coordinates, self::line(...), 1),
            'Polygon' => self::polygon($coordinates),
            'MultiPolygon' => self::list($coordinates, self::polygon(...), 1),
        };
    }

    /**
     * @return array{0: float, 1: float}
     */
    private static function position(mixed $position): array
    {
        if (! is_array($position) || count($position) < 2 || ! is_numeric($position[0] ?? null) || ! is_numeric($position[1] ?? null)) {
            throw new InvalidArgumentException('Invalid position.');
        }

        $lng = (float) $position[0];
        $lat = (float) $position[1];

        if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
            throw new InvalidArgumentException('Position out of range.');
        }

        return [round($lng, self::PRECISION), round($lat, self::PRECISION)];
    }

    private static function line(mixed $positions): array
    {
        return self::list($positions, self::position(...), 2);
    }

    private static function polygon(mixed $rings): array
    {
        return self::list($rings, function (mixed $ring): array {
            $ring = self::list($ring, self::position(...), 4);

            if ($ring[0] !== $ring[count($ring) - 1]) {
                throw new InvalidArgumentException('Polygon ring is not closed.');
            }

            return $ring;
        }, 1);
    }

    private static function list(mixed $items, callable $map, int $minimum): array
    {
        if (! is_array($items) || count($items) < $minimum || ! array_is_list($items)) {
            throw new InvalidArgumentException('Invalid coordinate list.');
        }

        return array_map($map, $items);
    }
}
