@php
    use Filament\Support\Facades\FilamentAsset;

    $statePath = $getStatePath();
    $id = $getId();
    $isDisabled = $isDisabled();
    $isSearchable = $isSearchable() && ! $isDisabled;
    $canLocateUser = $canLocateUser() && ! $isDisabled;
    $config = $getMapConfig();
    $options = [
        'mode' => 'picker',
        'draggable' => $isMarkerDraggable(),
        'clickToPlace' => $canClickToPlace(),
        'disabled' => $isDisabled,
        'addressField' => $getAddressField(),
    ];
    $key = 'fi-maps-location-' . md5($statePath . json_encode([$config, $options, $isSearchable, $canLocateUser]));
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        wire:key="{{ $key }}"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('location-picker', 'certles/filament-maps') }}"
        x-load-css="[@js(FilamentAsset::getStyleHref('filament-maps', 'certles/filament-maps'))]"
        x-data="locationPickerComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            config: @js($config),
            options: @js($options),
        })"
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-maps fi-maps-picker fi-maps-location']) }}
    >
        @if ($isSearchable || $canLocateUser)
            <div class="fi-maps-toolbar">
                @if ($isSearchable)
                    @include('filament-maps::partials.search', ['id' => $id])
                @endif

                @if ($canLocateUser)
                    <x-filament::icon-button
                        icon="heroicon-m-map-pin"
                        color="gray"
                        :label="__('filament-maps::maps.locate')"
                        :tooltip="__('filament-maps::maps.locate')"
                        x-on:click="locate()"
                        x-bind:disabled="locateStatus === 'locating'"
                    />
                @endif
            </div>

            @if ($canLocateUser)
                <p x-show="locateStatus === 'denied'" x-cloak class="fi-maps-locate-status" role="status">
                    {{ __('filament-maps::maps.locate_denied') }}
                </p>
                <p x-show="locateStatus === 'unavailable'" x-cloak class="fi-maps-locate-status" role="status">
                    {{ __('filament-maps::maps.locate_unavailable') }}
                </p>
            @endif
        @endif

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
