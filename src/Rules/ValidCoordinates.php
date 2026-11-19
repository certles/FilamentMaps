<?php

namespace Certles\FilamentMaps\Rules;

use Certles\FilamentMaps\Support\Coordinates;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCoordinates implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        if (Coordinates::normalize($value) === null) {
            $fail(__('filament-maps::validation.invalid_coordinates'));
        }
    }
}
