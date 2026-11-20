<?php

namespace Certles\FilamentMaps\Geocoding;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Caches results of any Geocoder. Failures are not cached.
 */
class CachedGeocoder implements Geocoder
{
    public function __construct(
        protected Geocoder $geocoder,
        protected Cache $cache,
        protected int $searchTtl = 86400,
        protected int $reverseTtl = 2592000,
    ) {}

    public function search(string $query, ?string $locale = null, ?float $nearLatitude = null, ?float $nearLongitude = null, int $limit = 5): array
    {
        // Rounded bias (about 10 km) so nearby map positions share entries.
        $key = $this->key('search', [mb_strtolower($query), $locale, $this->round($nearLatitude, 1), $this->round($nearLongitude, 1), $limit]);

        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return array_map(GeocodingResult::fromArray(...), $cached);
        }

        $results = $this->geocoder->search($query, $locale, $nearLatitude, $nearLongitude, $limit);

        $this->cache->put($key, array_map(fn (GeocodingResult $result): array => $result->toArray(), $results), $this->searchTtl);

        return $results;
    }

    public function reverse(float $latitude, float $longitude, ?string $locale = null): ?GeocodingResult
    {
        // About 1 m precision.
        $key = $this->key('reverse', [$this->round($latitude, 5), $this->round($longitude, 5), $locale]);

        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return $cached === [] ? null : GeocodingResult::fromArray($cached);
        }

        $result = $this->geocoder->reverse($latitude, $longitude, $locale);

        $this->cache->put($key, $result?->toArray() ?? [], $this->reverseTtl);

        return $result;
    }

    /**
     * @param  list<mixed>  $parts
     */
    protected function key(string $type, array $parts): string
    {
        return 'filament-maps:geocoding:' . $type . ':' . md5(get_class($this->geocoder) . json_encode($parts));
    }

    protected function round(?float $value, int $precision): ?float
    {
        return $value === null ? null : round($value, $precision);
    }
}
