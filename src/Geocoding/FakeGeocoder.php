<?php

namespace Certles\FilamentMaps\Geocoding;

/**
 * For tests and local demos: answers from a fixed list without network calls.
 *
 *     $this->app->instance(Geocoder::class, new FakeGeocoder([
 *         new GeocodingResult('Main Square, Kraków', 'Rynek Główny, 31-042 Kraków, Poland', 50.0617, 19.9373),
 *     ]));
 */
class FakeGeocoder implements Geocoder
{
    /** @var list<array{type: string, query?: string, lat?: float, lng?: float}> */
    public array $requests = [];

    /**
     * @param  list<GeocodingResult>  $results
     */
    public function __construct(
        protected array $results = [],
        protected bool $failing = false,
    ) {}

    public function search(string $query, ?string $locale = null, ?float $nearLatitude = null, ?float $nearLongitude = null, int $limit = 5): array
    {
        $this->requests[] = ['type' => 'search', 'query' => $query];
        $this->failIfNeeded();

        $needle = mb_strtolower($query);

        return array_slice(array_values(array_filter(
            $this->results,
            fn (GeocodingResult $result): bool => str_contains(mb_strtolower($result->label), $needle),
        )), 0, $limit);
    }

    public function reverse(float $latitude, float $longitude, ?string $locale = null): ?GeocodingResult
    {
        $this->requests[] = ['type' => 'reverse', 'lat' => $latitude, 'lng' => $longitude];
        $this->failIfNeeded();

        $nearest = null;
        $nearestDistance = INF;

        foreach ($this->results as $result) {
            $distance = ($result->latitude - $latitude) ** 2 + ($result->longitude - $longitude) ** 2;

            if ($distance < $nearestDistance) {
                $nearest = $result;
                $nearestDistance = $distance;
            }
        }

        return $nearest;
    }

    protected function failIfNeeded(): void
    {
        if ($this->failing) {
            throw new GeocodingException('Fake geocoder failure.');
        }
    }
}
