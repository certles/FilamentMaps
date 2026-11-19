<?php

namespace Certles\FilamentMaps\Tables\Columns;

use Certles\FilamentMaps\Concerns\HasMapConfiguration;
use Certles\FilamentMaps\Support\Coordinates;
use Closure;
use Filament\Tables\Columns\Column;

/**
 * Small, non-interactive map preview in a table cell. The map is created only
 * when the cell scrolls into view, so long tables stay fast.
 */
class MapColumn extends Column
{
    use HasMapConfiguration;

    protected string $view = 'filament-maps::tables.columns.map-column';

    protected string | int | Closure | null $mapWidth = null;

    public function mapWidth(string | int | Closure $width): static
    {
        $this->mapWidth = $width;

        return $this;
    }

    public function getMapWidth(): string
    {
        $width = $this->evaluate($this->mapWidth) ?? '10rem';

        return is_int($width) ? "{$width}px" : $width;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function getCoordinates(): ?array
    {
        return Coordinates::normalize($this->getState());
    }

    protected function getDefaultMapHeight(): string
    {
        return '6rem';
    }

    public function getDefaultZoom(): int
    {
        return (int) ($this->evaluate($this->defaultZoom) ?? 14);
    }
}
