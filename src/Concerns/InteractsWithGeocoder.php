<?php

namespace Certles\FilamentMaps\Concerns;

use Certles\FilamentMaps\Geocoding\Geocoder;
use Certles\FilamentMaps\Geocoding\GeocodingException;
use Certles\FilamentMaps\Geocoding\GeocodingResult;
use Closure;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Address search and reverse geocoding callable from the field's JavaScript
 * (Filament #[Exposed] methods). Requests run on the server: provider keys
 * stay secret, results are cached and each user is rate limited.
 */
trait InteractsWithGeocoder
{
    protected bool | Closure $isSearchable = true;

    public function searchable(bool | Closure $condition = true): static
    {
        $this->isSearchable = $condition;

        return $this;
    }

    public function isSearchable(): bool
    {
        return (bool) $this->evaluate($this->isSearchable);
    }

    /**
     * @return array{results: list<array<string, mixed>>, error: string|null}
     */
    #[Exposed]
    #[Renderless]
    public function searchAddress(string $query, mixed $lat = null, mixed $lng = null): array
    {
        $query = trim(mb_substr($query, 0, 200));

        if (! $this->isSearchable() || mb_strlen($query) < 3) {
            return ['results' => [], 'error' => null];
        }

        return $this->geocode(function (Geocoder $geocoder) use ($query, $lat, $lng): array {
            $results = $geocoder->search(
                $query,
                app()->getLocale(),
                is_numeric($lat) ? (float) $lat : null,
                is_numeric($lng) ? (float) $lng : null,
                (int) config('filament-maps.geocoding.results', 5),
            );

            return array_map(fn (GeocodingResult $result): array => $result->toArray(), $results);
        });
    }

    /**
     * @return array{results: list<array<string, mixed>>, error: string|null}
     */
    #[Exposed]
    #[Renderless]
    public function reverseGeocode(mixed $lat, mixed $lng): array
    {
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return ['results' => [], 'error' => null];
        }

        return $this->geocode(function (Geocoder $geocoder) use ($lat, $lng): array {
            $result = $geocoder->reverse((float) $lat, (float) $lng, app()->getLocale());

            return $result ? [$result->toArray()] : [];
        });
    }

    /**
     * @param  Closure(Geocoder): list<array<string, mixed>>  $callback
     * @return array{results: list<array<string, mixed>>, error: string|null}
     */
    protected function geocode(Closure $callback): array
    {
        $key = 'filament-maps:geocoding:' . (auth()->id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($key, (int) config('filament-maps.geocoding.rate_limit', 30))) {
            return ['results' => [], 'error' => 'rate_limited'];
        }

        RateLimiter::hit($key, 60);

        try {
            return ['results' => $callback(app(Geocoder::class)), 'error' => null];
        } catch (GeocodingException $exception) {
            report($exception);

            return ['results' => [], 'error' => 'unavailable'];
        } catch (Throwable $exception) {
            report($exception);

            return ['results' => [], 'error' => 'unavailable'];
        }
    }
}
