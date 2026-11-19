@php
    use Filament\Support\Facades\FilamentAsset;

    $coordinates = $getCoordinates();
    $config = $getMapConfig();
    $key = 'fi-maps-entry-' . md5(json_encode([$getStatePath(), $coordinates, $config]));
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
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
                options: { mode: 'display' },
            })"
            {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps fi-maps-entry']) }}
        >
            <div
                x-ref="map"
                class="fi-maps-map"
                style="height: {{ $getMapHeight() }}"
                role="img"
                aria-label="{{ __('filament-maps::maps.location_at', ['lat' => $coordinates['lat'], 'lng' => $coordinates['lng']]) }}"
            ></div>
        </div>
    @else
        <span class="fi-maps-empty">{{ __('filament-maps::maps.no_location') }}</span>
    @endif
</x-dynamic-component>
