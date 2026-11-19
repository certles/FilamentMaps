@php
    use Filament\Support\Facades\FilamentAsset;

    $statePath = $getStatePath();
    $id = $getId();
    $isDisabled = $isDisabled();
    $config = $getMapConfig();
    $options = [
        'mode' => 'picker',
        'draggable' => $isMarkerDraggable(),
        'clickToPlace' => $canClickToPlace(),
        'disabled' => $isDisabled,
    ];
    // Replaces the element when its configuration changes; the map itself is
    // ignored by Livewire morphing, so a stale instance is never kept.
    $key = 'fi-maps-picker-' . md5($statePath . json_encode([$config, $options]));
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        wire:key="{{ $key }}"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('map', 'certles/filament-maps') }}"
        x-load-css="[@js(FilamentAsset::getStyleHref('filament-maps', 'certles/filament-maps'))]"
        x-data="filamentMapsComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            config: @js($config),
            options: @js($options),
        })"
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps fi-maps-picker']) }}
    >
        <div
            x-ref="map"
            class="fi-maps-map"
            style="height: {{ $getMapHeight() }}"
            role="application"
            aria-label="{{ __('filament-maps::maps.picker_label') }}"
        ></div>

        @if ($hasCoordinateInputs())
            <div class="fi-maps-coordinates">
                <x-filament::input.wrapper :disabled="$isDisabled" :prefix="__('filament-maps::maps.latitude')">
                    <x-filament::input
                        type="number"
                        step="any"
                        min="-90"
                        max="90"
                        :id="$id"
                        :disabled="$isDisabled"
                        x-model="latitude"
                        x-on:change="applyInputs()"
                        inputmode="decimal"
                    />
                </x-filament::input.wrapper>

                <x-filament::input.wrapper :disabled="$isDisabled" :prefix="__('filament-maps::maps.longitude')">
                    <x-filament::input
                        type="number"
                        step="any"
                        min="-180"
                        max="180"
                        :id="$id . '-lng'"
                        :disabled="$isDisabled"
                        x-model="longitude"
                        x-on:change="applyInputs()"
                        inputmode="decimal"
                    />
                </x-filament::input.wrapper>

                @unless ($isDisabled)
                    <x-filament::button
                        color="gray"
                        size="sm"
                        outlined
                        x-on:click="clear()"
                        x-bind:disabled="state === null"
                    >
                        {{ __('filament-maps::maps.clear') }}
                    </x-filament::button>
                @endunless
            </div>
        @endif
    </div>
</x-dynamic-component>
