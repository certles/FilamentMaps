<?php

namespace Certles\FilamentMaps\Forms\Components;

use Certles\FilamentMaps\Concerns\HasMapConfiguration;
use Certles\FilamentMaps\Rules\ValidCoordinates;
use Certles\FilamentMaps\Support\Coordinates;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Location picker: click the map or drag the marker to set a point, or type
 * the coordinates. State: ['lat' => float, 'lng' => float] or null.
 *
 * Optionally mirrors the point into two sibling fields (for separate
 * latitude/longitude database columns) via latitudeField()/longitudeField().
 */
class MapPicker extends Field
{
    use HasMapConfiguration;

    protected string $view = 'filament-maps::forms.components.map-picker';

    protected bool | Closure $isMarkerDraggable = true;

    protected bool | Closure $canClickToPlace = true;

    protected bool | Closure $hasCoordinateInputs = true;

    protected string | Closure | null $latitudeField = null;

    protected string | Closure | null $longitudeField = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(null);

        $this->rule(new ValidCoordinates);

        $this->afterStateHydrated(static function (MapPicker $component, mixed $state, Get $get): void {
            $coordinates = Coordinates::normalize($state);

            if (($coordinates === null) && $component->usesSeparateFields()) {
                $coordinates = Coordinates::normalize([
                    'lat' => $get($component->getLatitudeField()),
                    'lng' => $get($component->getLongitudeField()),
                ]);
            }

            $component->state($coordinates);
        });

        $this->afterStateUpdated(static function (MapPicker $component, mixed $state, Set $set): void {
            if (! $component->usesSeparateFields()) {
                return;
            }

            $coordinates = Coordinates::normalize($state);

            $set($component->getLatitudeField(), $coordinates['lat'] ?? null);
            $set($component->getLongitudeField(), $coordinates['lng'] ?? null);
        });

        $this->dehydrateStateUsing(static fn (mixed $state): ?array => Coordinates::normalize($state));

        // With separate latitude/longitude columns the picker itself is not a
        // model attribute, so it must not be saved under its own name.
        $this->dehydrated(static fn (MapPicker $component): bool => ! $component->usesSeparateFields());
    }

    public function draggable(bool | Closure $condition = true): static
    {
        $this->isMarkerDraggable = $condition;

        return $this;
    }

    public function clickToPlace(bool | Closure $condition = true): static
    {
        $this->canClickToPlace = $condition;

        return $this;
    }

    public function coordinateInputs(bool | Closure $condition = true): static
    {
        $this->hasCoordinateInputs = $condition;

        return $this;
    }

    public function latitudeField(string | Closure $statePath): static
    {
        $this->latitudeField = $statePath;

        return $this;
    }

    public function longitudeField(string | Closure $statePath): static
    {
        $this->longitudeField = $statePath;

        return $this;
    }

    public function isMarkerDraggable(): bool
    {
        return (bool) $this->evaluate($this->isMarkerDraggable);
    }

    public function canClickToPlace(): bool
    {
        return (bool) $this->evaluate($this->canClickToPlace);
    }

    public function hasCoordinateInputs(): bool
    {
        return (bool) $this->evaluate($this->hasCoordinateInputs);
    }

    public function getLatitudeField(): ?string
    {
        return $this->evaluate($this->latitudeField);
    }

    public function getLongitudeField(): ?string
    {
        return $this->evaluate($this->longitudeField);
    }

    public function usesSeparateFields(): bool
    {
        return filled($this->getLatitudeField()) && filled($this->getLongitudeField());
    }
}
