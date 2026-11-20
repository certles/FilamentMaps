<?php

namespace Certles\FilamentMaps\Tests\Fixtures;

use Certles\FilamentMaps\Forms\Components\GeoJsonPicker;
use Certles\FilamentMaps\Forms\Components\LocationPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

class AdvancedForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public ?array $data = [];

    public ?array $saved = null;

    public function mount(array $initial = []): void
    {
        $this->form->fill($initial);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                LocationPicker::make('location')->addressField('address'),
                TextInput::make('address'),
                GeoJsonPicker::make('area')->maxShapes(2),
            ])
            ->statePath('data');
    }

    public function fieldKey(string $name): string
    {
        foreach ($this->form->getFlatComponents(withAbsoluteKeys: true) as $key => $component) {
            if (method_exists($component, 'getName') && $component->getName() === $name) {
                return $component->getKey();
            }
        }

        throw new \RuntimeException("No field {$name}.");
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
