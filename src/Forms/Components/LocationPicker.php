<?php

namespace Certles\FilamentMaps\Forms\Components;

use Certles\FilamentMaps\Forms\Components\MapPicker;
use Certles\FilamentMaps\Concerns\InteractsWithGeocoder;
use Closure;

/**
 * MapPicker with address search, reverse geocoding into an address field and
 * a "use my location" button.
 *
 *     LocationPicker::make('location')->addressField('address')
 */
class LocationPicker extends MapPicker
{
    use InteractsWithGeocoder;

    protected string $view = 'filament-maps::forms.components.location-picker';

    protected string | Closure | null $addressField = null;

    protected bool | Closure $canLocateUser = true;

    /**
     * Sibling field (relative state path) that receives the address of the
     * picked point. Typing in that field is never overwritten unless the
     * point changes.
     */
    public function addressField(string | Closure | null $statePath): static
    {
        $this->addressField = $statePath;

        return $this;
    }

    public function getAddressField(): ?string
    {
        return $this->evaluate($this->addressField);
    }

    /**
     * Button that centres the map on the browser's location (HTTPS only).
     */
    public function locateUser(bool | Closure $condition = true): static
    {
        $this->canLocateUser = $condition;

        return $this;
    }

    public function canLocateUser(): bool
    {
        return (bool) $this->evaluate($this->canLocateUser);
    }
}
