<?php

namespace Certles\FilamentMaps\Concerns;

use Closure;

trait HasMapConfiguration
{
    /**
     * @var array{lat: float, lng: float}|Closure|null
     */
    protected array | Closure | null $defaultCenter = null;

    protected int | Closure | null $defaultZoom = null;

    protected string | int | Closure | null $mapHeight = null;

    protected string | Closure | null $tileUrl = null;

    protected string | Closure | null $tileAttribution = null;

    protected int | Closure | null $maxZoom = null;

    public function defaultCenter(float | Closure $latitude, ?float $longitude = null): static
    {
        $this->defaultCenter = $latitude instanceof Closure
            ? $latitude
            : ['lat' => $latitude, 'lng' => (float) $longitude];

        return $this;
    }

    public function defaultZoom(int | Closure $zoom): static
    {
        $this->defaultZoom = $zoom;

        return $this;
    }

    public function mapHeight(string | int | Closure $height): static
    {
        $this->mapHeight = $height;

        return $this;
    }

    public function tiles(string | Closure $url, string | Closure | null $attribution = null, int | Closure | null $maxZoom = null): static
    {
        $this->tileUrl = $url;
        $this->tileAttribution = $attribution;
        $this->maxZoom = $maxZoom;

        return $this;
    }

    /**
     * @return array{lat: float, lng: float}
     */
    public function getDefaultCenter(): array
    {
        $center = $this->evaluate($this->defaultCenter) ?? config('filament-maps.default_center');

        return [
            'lat' => (float) ($center['lat'] ?? 0),
            'lng' => (float) ($center['lng'] ?? 0),
        ];
    }

    public function getDefaultZoom(): int
    {
        return (int) ($this->evaluate($this->defaultZoom) ?? config('filament-maps.default_zoom', 13));
    }

    public function getMapHeight(): string
    {
        $height = $this->evaluate($this->mapHeight) ?? $this->getDefaultMapHeight();

        return is_int($height) ? "{$height}px" : $height;
    }

    protected function getDefaultMapHeight(): string
    {
        return '20rem';
    }

    /**
     * Configuration passed to the Alpine component.
     *
     * @return array<string, mixed>
     */
    public function getMapConfig(): array
    {
        return [
            'center' => $this->getDefaultCenter(),
            'zoom' => $this->getDefaultZoom(),
            'tileUrl' => $this->evaluate($this->tileUrl) ?? config('filament-maps.tiles.url'),
            'attribution' => $this->evaluate($this->tileAttribution) ?? config('filament-maps.tiles.attribution'),
            'maxZoom' => (int) ($this->evaluate($this->maxZoom) ?? config('filament-maps.tiles.max_zoom', 19)),
        ];
    }
}
