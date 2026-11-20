<?php

namespace Certles\FilamentMaps\Forms\Components;

use Certles\FilamentMaps\Concerns\HasMapConfiguration;
use Certles\FilamentMaps\Concerns\InteractsWithGeocoder;
use Certles\FilamentMaps\Rules\ValidGeoJson;
use Certles\FilamentMaps\Support\GeoJson;
use Closure;
use Filament\Forms\Components\Field;

/**
 * Draw and edit shapes on a map. State: a GeoJSON FeatureCollection (array)
 * or null. Store it in a JSON column with an "array" cast.
 *
 *     GeoJsonPicker::make('service_area')->shapes(['polygon', 'rectangle'])->maxShapes(1)
 */
class GeoJsonPicker extends Field
{
    use HasMapConfiguration;
    use InteractsWithGeocoder;

    public const SHAPES = ['marker', 'polyline', 'polygon', 'rectangle'];

    protected string $view = 'filament-maps::forms.components.geojson-picker';

    /** @var list<string>|Closure */
    protected array | Closure $shapes = self::SHAPES;

    protected int | Closure | null $maxShapes = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(null);

        $this->rule(new ValidGeoJson(fn (): ?int => $this->getMaxShapes()));

        $this->afterStateHydrated(static function (GeoJsonPicker $component, mixed $state): void {
            $component->state(GeoJson::normalize($state));
        });

        $this->dehydrateStateUsing(static fn (mixed $state): ?array => GeoJson::normalize($state));

        // Search only helps to find the area before drawing.
        $this->searchable(false);
    }

    /**
     * @param  list<string>|Closure  $shapes  Any of: marker, polyline, polygon, rectangle.
     */
    public function shapes(array | Closure $shapes): static
    {
        $this->shapes = $shapes;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getShapes(): array
    {
        return array_values(array_intersect(self::SHAPES, (array) $this->evaluate($this->shapes)));
    }

    /**
     * With a limit of 1, drawing a new shape replaces the old one.
     */
    public function maxShapes(int | Closure | null $max): static
    {
        $this->maxShapes = $max;

        return $this;
    }

    public function getMaxShapes(): ?int
    {
        $max = $this->evaluate($this->maxShapes);

        return $max === null ? null : max(1, (int) $max);
    }

    protected function getDefaultMapHeight(): string
    {
        return '24rem';
    }
}
