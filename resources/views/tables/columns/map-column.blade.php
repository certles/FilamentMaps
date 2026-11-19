@php
    use Filament\Support\Facades\FilamentAsset;

    $coordinates = $getCoordinates();
    $config = $getMapConfig();
    $key = 'fi-maps-column-' . md5(json_encode([$record?->getKey(), $coordinates, $config]));
@endphp

<div {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps-column-cell']) }}>
    @if ($coordinates)
        <div
            wire:ignore
            wire:key="{{ $key }}"
            x-load
            x-load-src="{{ FilamentAsset::getAlpineComponentSrc('map', 'certles/filament-maps') }}"
            x-load-css="[@js(FilamentAsset::getStyleHref('filament-maps', 'certles/filament-maps'))]"
            x-data="filamentMapsComponent({
                state: @js($coordinates),
                config: @js($config),
                options: { mode: 'column' },
            })"
            class="fi-maps fi-maps-column"
        >
            <div
                x-ref="map"
                class="fi-maps-map"
                style="width: {{ $getMapWidth() }}; height: {{ $getMapHeight() }}"
                role="img"
                aria-label="{{ __('filament-maps::maps.location_at', ['lat' => $coordinates['lat'], 'lng' => $coordinates['lng']]) }}"
            ></div>
        </div>
    @else
        <span class="fi-maps-empty">{{ __('filament-maps::maps.no_location') }}</span>
    @endif
</div>
