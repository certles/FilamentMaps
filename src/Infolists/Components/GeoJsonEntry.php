<?php

namespace Certles\FilamentMaps\Infolists\Components;

use Certles\FilamentMaps\Concerns\HasMapConfiguration;
use Certles\FilamentMaps\Support\GeoJson;
use Filament\Infolists\Components\Entry;

/**
 * Read-only map with GeoJSON shapes, zoomed to fit them.
 */
class GeoJsonEntry extends Entry
{
    use HasMapConfiguration;

    protected string $view = 'filament-maps::infolists.components.geojson-entry';

    /**
     * @return array<string, mixed>|null
     */
    public function getGeoJson(): ?array
    {
        return GeoJson::normalize($this->getState());
    }

    protected function getDefaultMapHeight(): string
    {
        return '20rem';
    }
}
