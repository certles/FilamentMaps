<?php

namespace Certles\FilamentMaps;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentMapsServiceProvider extends PackageServiceProvider
{
    public const PACKAGE = 'certles/filament-maps';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-maps')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews();
    }

    public function packageBooted(): void
    {
        FilamentAsset::register([
            AlpineComponent::make('map', __DIR__ . '/../resources/dist/components/map.js'),
            Css::make('filament-maps', __DIR__ . '/../resources/dist/filament-maps.css')->loadedOnRequest(),
        ], static::PACKAGE);
    }
}
