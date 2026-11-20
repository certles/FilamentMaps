<?php

namespace Certles\FilamentMaps;

use Certles\FilamentMaps\Geocoding\CachedGeocoder;
use Certles\FilamentMaps\Geocoding\Geocoder;
use Certles\FilamentMaps\Geocoding\PhotonGeocoder;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Http\Client\Factory as HttpFactory;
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

    public function packageRegistered(): void
    {
        $this->app->singleton(Geocoder::class, function ($app): Geocoder {
            $config = $app['config']->get('filament-maps.geocoding', []);

            return new CachedGeocoder(
                new PhotonGeocoder(
                    $app->make(HttpFactory::class),
                    $config['photon']['url'] ?? 'https://photon.komoot.io',
                    $config['photon']['languages'] ?? ['default', 'de', 'en', 'fr'],
                    (int) ($config['photon']['timeout'] ?? 5),
                    $config['user_agent'] ?? null,
                ),
                $app['cache']->store(),
                (int) ($config['cache_ttl']['search'] ?? 86400),
                (int) ($config['cache_ttl']['reverse'] ?? 2592000),
            );
        });
    }

    public function packageBooted(): void
    {
        // Loaded only on pages that show the field (x-load / x-load-css).
        FilamentAsset::register([
            AlpineComponent::make('map', __DIR__ . '/../resources/dist/components/map.js'),
            AlpineComponent::make('location-picker', __DIR__ . '/../resources/dist/components/location-picker.js'),
            AlpineComponent::make('geojson-map', __DIR__ . '/../resources/dist/components/geojson-map.js'),
            Css::make('filament-maps', __DIR__ . '/../resources/dist/filament-maps.css')->loadedOnRequest(),
        ], static::PACKAGE);
    }
}
