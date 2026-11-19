<?php

use Certles\FilamentMaps\Tests\Fixtures\LocationForm;
use Livewire\Livewire;

it('hydrates a JSON location into lat/lng state', function () {
    Livewire::test(LocationForm::class, ['initial' => ['location' => ['latitude' => '52.2297', 'longitude' => '21.0122']]])
        ->assertSet('data.location', ['lat' => 52.2297, 'lng' => 21.0122]);
});

it('keeps an empty location empty', function () {
    Livewire::test(LocationForm::class, ['initial' => ['location' => null]])
        ->assertSet('data.location', null)
        ->call('save')
        ->assertSet('saved.location', null);
});

it('reads separate latitude and longitude fields into the picker', function () {
    Livewire::test(LocationForm::class, ['initial' => ['latitude' => '50.0617', 'longitude' => '19.9373']])
        ->assertSet('data.picker', ['lat' => 50.0617, 'lng' => 19.9373]);
});

it('writes the picked point back to separate fields and does not save the picker itself', function () {
    $component = Livewire::test(LocationForm::class, ['initial' => ['latitude' => '50.0617', 'longitude' => '19.9373']])
        ->set('data.picker', ['lat' => 51.1079, 'lng' => 17.0385])
        ->assertSet('data.latitude', 51.1079)
        ->assertSet('data.longitude', 17.0385)
        ->call('save');

    expect($component->get('saved'))
        ->toHaveKey('latitude', 51.1079)
        ->toHaveKey('longitude', 17.0385)
        ->not->toHaveKey('picker');
});

it('clears separate fields when the point is removed', function () {
    Livewire::test(LocationForm::class, ['initial' => ['latitude' => '50.0617', 'longitude' => '19.9373']])
        ->set('data.picker', null)
        ->assertSet('data.latitude', null)
        ->assertSet('data.longitude', null);
});

it('rejects coordinates outside the valid range', function () {
    Livewire::test(LocationForm::class)
        ->set('data.location', ['lat' => 95, 'lng' => 10])
        ->call('save')
        ->assertHasErrors(['data.location']);
});

it('renders the lazy-loaded Alpine component with the package assets', function () {
    Livewire::test(LocationForm::class, ['initial' => ['location' => ['lat' => 52.2, 'lng' => 21.0]]])
        ->assertSeeHtml('filamentMapsComponent(')
        ->assertSeeHtml('certles/filament-maps/components/map.js')
        ->assertSeeHtml('filament-maps.css')
        ->assertSeeHtml('wire:ignore');
});
