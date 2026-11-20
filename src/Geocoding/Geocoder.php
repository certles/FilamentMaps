<?php

namespace Certles\FilamentMaps\Geocoding;

/**
 * Bind your own implementation in a service provider to use another provider:
 *
 *     $this->app->singleton(Geocoder::class, fn () => new MyGeocoder(...));
 *
 * Implementations should return an empty array / null when nothing is found
 * and throw GeocodingException when the provider cannot be reached.
 */
interface Geocoder
{
    /**
     * @return list<GeocodingResult>
     *
     * @throws GeocodingException
     */
    public function search(string $query, ?string $locale = null, ?float $nearLatitude = null, ?float $nearLongitude = null, int $limit = 5): array;

    /**
     * @throws GeocodingException
     */
    public function reverse(float $latitude, float $longitude, ?string $locale = null): ?GeocodingResult;
}
