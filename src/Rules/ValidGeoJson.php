<?php

namespace Certles\FilamentMaps\Rules;

use Certles\FilamentMaps\Support\GeoJson;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidGeoJson implements ValidationRule
{
    /**
     * @param  int|(Closure(): ?int)|null  $maxFeatures
     */
    public function __construct(
        protected int | Closure | null $maxFeatures = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        if (! GeoJson::isValid($value)) {
            $fail(__('filament-maps::validation.invalid_geojson'));

            return;
        }

        $max = $this->maxFeatures instanceof Closure ? ($this->maxFeatures)() : $this->maxFeatures;

        if ($max !== null && GeoJson::featureCount($value) > $max) {
            $fail(trans_choice('filament-maps::validation.too_many_shapes', $max, ['max' => $max]));
        }
    }
}
