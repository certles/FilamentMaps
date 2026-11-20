@php
    use Filament\Support\Facades\FilamentAsset;

    $geoJson = $getGeoJson();
    $config = $getMapConfig();
    $key = 'fi-maps-geojson-entry-' . md5(json_encode([$getStatePath(), $geoJson, $config]));
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @if ($geoJson)
        <div
            wire:ignore
            wire:key="{{ $key }}"
            x-load
            x-load-src="{{ FilamentAsset::getAlpineComponentSrc('geojson-map', 'certles/filament-maps') }}"
            x-load-css="[@js(FilamentAsset::getStyleHref('filament-maps', 'certles/filament-maps'))]"
            x-data="geoJsonMapComponent({
                state: @js($geoJson),
                config: @js($config),
                options: { mode: 'display' },
            })"
            {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps fi-maps-geojson fi-maps-entry']) }}
        >
            <div
                x-ref="map"
                class="fi-maps-map"
                style="height: {{ $getMapHeight() }}"
                role="img"
                aria-label="{{ trans_choice('filament-maps::maps.shapes_on_map', count($geoJson['features']), ['count' => count($geoJson['features'])]) }}"
            ></div>
        </div>
    @else
        <span class="fi-maps-empty">{{ __('filament-maps::maps.no_shapes') }}</span>
    @endif
</x-dynamic-component>
