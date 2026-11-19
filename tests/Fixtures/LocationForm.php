<?php

namespace Certles\FilamentMaps\Tests\Fixtures;

use Certles\FilamentMaps\Forms\Components\MapPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

class LocationForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public ?array $data = [];

    /** @var array<string, mixed> */
    public array $initial = [];

    public ?array $saved = null;

    public function mount(array $initial = []): void
    {
        $this->initial = $initial;
        $this->form->fill($initial);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                MapPicker::make('location'),
                MapPicker::make('picker')
                    ->latitudeField('latitude')
                    ->longitudeField('longitude'),
                TextInput::make('latitude'),
                TextInput::make('longitude'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->saved = $this->form->getState();
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
