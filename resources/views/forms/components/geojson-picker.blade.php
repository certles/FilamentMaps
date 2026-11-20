@php
    use Filament\Support\Facades\FilamentAsset;

    $statePath = $getStatePath();
    $id = $getId();
    $isDisabled = $isDisabled();
    $isSearchable = $isSearchable() && ! $isDisabled;
    $config = $getMapConfig();
    $options = [
        'mode' => 'picker',
        'disabled' => $isDisabled,
        'shapes' => $getShapes(),
        'maxShapes' => $getMaxShapes(),
    ];
    $key = 'fi-maps-geojson-' . md5($statePath . json_encode([$config, $options, $isSearchable]));
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        wire:key="{{ $key }}"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('geojson-map', 'certles/filament-maps') }}"
        x-load-css="[@js(FilamentAsset::getStyleHref('filament-maps', 'certles/filament-maps'))]"
        x-data="geoJsonMapComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            config: @js($config),
            options: @js($options),
        })"
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps fi-maps-geojson']) }}
    >
        @if ($isSearchable)
            <div class="fi-maps-toolbar">
                @include('filament-maps::partials.search', ['id' => $id])
            </div>
        @endif

        <div
            x-ref="map"
            id="{{ $id }}"
            class="fi-maps-map"
            style="height: {{ $getMapHeight() }}"
            role="application"
            aria-label="{{ __('filament-maps::maps.drawing_label') }}"
        ></div>

        @unless ($isDisabled)
            <div class="fi-maps-geojson-actions">
                <x-filament::button
                    color="gray"
                    size="sm"
                    outlined
                    x-on:click="clearShapes()"
                    x-bind:disabled="! state"
                >
                    {{ __('filament-maps::maps.clear_shapes') }}
                </x-filament::button>
            </div>
        @endunless
    </div>
</x-dynamic-component>
