<?php

namespace Certles\FilamentMaps\Infolists\Components;

use Certles\FilamentMaps\Concerns\HasMapConfiguration;
use Certles\FilamentMaps\Support\Coordinates;
use Filament\Infolists\Components\Entry;

/**
 * Read-only map with a marker, for infolists (view pages).
 */
class MapEntry extends Entry
{
    use HasMapConfiguration;

    protected string $view = 'filament-maps::infolists.components.map-entry';

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function getCoordinates(): ?array
    {
        return Coordinates::normalize($this->getState());
    }

    protected function getDefaultMapHeight(): string
    {
        return '16rem';
    }
}
