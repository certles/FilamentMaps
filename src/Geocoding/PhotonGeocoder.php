<?php

namespace Certles\FilamentMaps\Geocoding;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;

/**
 * Photon (https://github.com/komoot/photon), OpenStreetMap data.
 *
 * Response format verified against real responses (tests/Fixtures/photon):
 * a GeoJSON FeatureCollection; geometry.coordinates = [lon, lat];
 * properties.extent = [west, north, east, south]; unsupported "lang" → HTTP 400.
 */
class PhotonGeocoder implements Geocoder
{
    /**
     * @param  list<string>  $languages
     */
    public function __construct(
        protected HttpFactory $http,
        protected string $url = 'https://photon.komoot.io',
        protected array $languages = ['default', 'de', 'en', 'fr'],
        protected int $timeout = 5,
        protected ?string $userAgent = null,
    ) {}

    public function search(string $query, ?string $locale = null, ?float $nearLatitude = null, ?float $nearLongitude = null, int $limit = 5): array
    {
        $parameters = [
            'q' => $query,
            'limit' => max(1, min($limit, 20)),
            'lang' => $this->language($locale),
        ];

        if ($nearLatitude !== null && $nearLongitude !== null) {
            $parameters['lat'] = round($nearLatitude, 5);
            $parameters['lon'] = round($nearLongitude, 5);
        }

        return array_values(array_filter(array_map(
            fn (array $feature): ?GeocodingResult => $this->toResult($feature),
            $this->features('/api/', $parameters),
        )));
    }

    public function reverse(float $latitude, float $longitude, ?string $locale = null): ?GeocodingResult
    {
        $features = $this->features('/reverse', [
            'lat' => round($latitude, 7),
            'lon' => round($longitude, 7),
            'limit' => 1,
            'lang' => $this->language($locale),
        ]);

        return isset($features[0]) ? $this->toResult($features[0]) : null;
    }

    /**
     * Maps an app locale ("pl", "en_US", "de-AT") to a language the instance
     * supports; anything else becomes "default" (local names).
     */
    public function language(?string $locale): string
    {
        $language = strtolower(substr((string) $locale, 0, 2));

        return ($language !== '' && in_array($language, $this->languages, true)) ? $language : 'default';
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return list<array<string, mixed>>
     */
    protected function features(string $path, array $parameters): array
    {
        try {
            $response = $this->request()->get(rtrim($this->url, '/') . $path, $parameters);
        } catch (ConnectionException $exception) {
            throw new GeocodingException('Photon could not be reached.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new GeocodingException("Photon returned HTTP {$response->status()}.");
        }

        $features = $response->json('features');

        return is_array($features) ? array_values(array_filter($features, 'is_array')) : [];
    }

    protected function request(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http
            ->timeout($this->timeout)
            ->acceptJson()
            ->withUserAgent($this->userAgent ?: (config('app.name', 'Laravel') . ' (Filament Maps)'));
    }

    /**
     * @param  array<string, mixed>  $feature
     */
    protected function toResult(array $feature): ?GeocodingResult
    {
        $coordinates = $feature['geometry']['coordinates'] ?? null;

        if (! is_array($coordinates) || ! is_numeric($coordinates[0] ?? null) || ! is_numeric($coordinates[1] ?? null)) {
            return null;
        }

        $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];

        $street = trim(($properties['street'] ?? '') . ' ' . ($properties['housenumber'] ?? ''));
        $place = $properties['city'] ?? $properties['town'] ?? $properties['village'] ?? $properties['locality'] ?? $properties['county'] ?? $properties['state'] ?? '';
        $locality = trim(($properties['postcode'] ?? '') . ' ' . $place);
        $name = trim((string) ($properties['name'] ?? ''));

        $addressParts = $this->unique([$street, $locality, $properties['country'] ?? '']);
        $labelParts = $this->unique([$name, ...$addressParts]);

        if ($labelParts === []) {
            return null;
        }

        return new GeocodingResult(
            label: implode(', ', $labelParts),
            address: implode(', ', $street !== '' ? $addressParts : $labelParts),
            latitude: round((float) $coordinates[1], 7),
            longitude: round((float) $coordinates[0], 7),
            bounds: $this->bounds($properties['extent'] ?? null),
        );
    }

    /**
     * @return array{south: float, west: float, north: float, east: float}|null
     */
    protected function bounds(mixed $extent): ?array
    {
        if (! is_array($extent) || count($extent) !== 4 || count(array_filter($extent, 'is_numeric')) !== 4) {
            return null;
        }

        [$west, $north, $east, $south] = array_map('floatval', $extent);

        return ['south' => $south, 'west' => $west, 'north' => $north, 'east' => $east];
    }

    /**
     * @param  list<mixed>  $parts
     * @return list<string>
     */
    protected function unique(array $parts): array
    {
        $result = [];

        foreach ($parts as $part) {
            $part = trim((string) $part);

            if ($part !== '' && ! in_array($part, $result, true)) {
                $result[] = $part;
            }
        }

        return $result;
    }
}
