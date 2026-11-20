<?php

namespace Certles\FilamentMaps\Geocoding;

final class GeocodingResult
{
    /**
     * @param  string  $label  Full description for a result list, e.g. "Palace of Culture and Science, Plac Defilad 1, 00-110 Warsaw, Poland".
     * @param  string  $address  Postal-style address without a place name, for an address field.
     * @param  array{south: float, west: float, north: float, east: float}|null  $bounds
     */
    public function __construct(
        public readonly string $label,
        public readonly string $address,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly ?array $bounds = null,
    ) {}

    /**
     * @return array{label: string, address: string, lat: float, lng: float, bounds: array{south: float, west: float, north: float, east: float}|null}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'address' => $this->address,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'bounds' => $this->bounds,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['label'],
            (string) ($data['address'] ?? $data['label']),
            (float) $data['lat'],
            (float) $data['lng'],
            $data['bounds'] ?? null,
        );
    }
}
