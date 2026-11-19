# Filament Maps

Map fields for [Filament](https://filamentphp.com) v4 and v5 that keep working where map plugins usually break: hidden tabs, collapsed sections, repeaters, modals, slide-overs and SPA mode.

- **`MapPicker`** form field: click the map, drag the marker or type the coordinates.
- **`MapColumn`** table column: a small map preview per row, created only when the row scrolls into view.
- **`MapEntry`** infolist entry: a read-only map on view pages.

Leaflet with OpenStreetMap tiles. No API key, no build step: the package ships prebuilt assets.

## Requirements

- PHP 8.2+
- Filament 4.x or 5.x

## Installation

```bash
composer require certles/filament-maps
php artisan filament:assets
```

Optionally publish the config file:

```bash
php artisan vendor:publish --tag=filament-maps-config
```

## Usage

### One JSON column

```php
// migration
$table->json('location')->nullable();

// model
protected function casts(): array
{
    return ['location' => 'array'];
}

// form
use Certles\FilamentMaps\Forms\Components\MapPicker;

MapPicker::make('location');
```

The state is `['lat' => 52.2297, 'lng' => 21.0122]` or `null`. An empty field is saved as `null`, never as `0,0`.

### Separate latitude and longitude columns

```php
MapPicker::make('location_picker')
    ->latitudeField('latitude')
    ->longitudeField('longitude'),

TextInput::make('latitude')->numeric(),
TextInput::make('longitude')->numeric(),
```

The picker reads both fields, writes the picked point back to them and is not saved itself. The two fields can also be `Hidden`.

### Table column and infolist entry

```php
use Certles\FilamentMaps\Tables\Columns\MapColumn;
use Certles\FilamentMaps\Infolists\Components\MapEntry;

MapColumn::make('location'),

MapEntry::make('location'),

// from separate columns
MapEntry::make('position')
    ->state(fn ($record) => ['lat' => $record->latitude, 'lng' => $record->longitude]),
```

### Options

```php
MapPicker::make('location')
    ->defaultCenter(50.0617, 19.9373)   // used when there is no point yet
    ->defaultZoom(12)
    ->mapHeight(400)                    // px, or any CSS length: '24rem'
    ->draggable(false)                  // marker cannot be dragged
    ->clickToPlace(false)               // clicking the map does not move the marker
    ->coordinateInputs(false)           // hide the latitude/longitude inputs
    ->tiles('https://{s}.tile.example.com/{z}/{x}/{y}.png', '&copy; Example', 18);

MapColumn::make('location')->mapWidth(200)->mapHeight(120);
```

Use `->live()` on the picker when other fields need to react to the point immediately.

## Tiles

OpenStreetMap's public tiles are fine for an admin panel with a handful of users. Read the [tile usage policy](https://operations.osmfoundation.org/policies/tiles/) and switch to a tile provider (`tiles()` or the config file) for heavier use.

## How it stays reliable

- The map is created only when its container becomes visible (`IntersectionObserver`), so maps in hidden tabs, collapsed sections and modals start with the right size.
- Every size change (tab switch, modal animation, sidebar collapse) calls Leaflet's `invalidateSize()` and re-centres the marker if the map was never visible.
- The map element is ignored by Livewire morphing and is replaced only when its configuration or record changes.
- The component cleans up on destroy, so SPA navigation and removed repeater items do not leak map instances.
- Mouse-wheel zoom turns on only after you click the map, so scrolling the page never gets stuck on it.

## Testing

```bash
composer test   # Pest, Filament 4 and 5 in CI
```

`tests/e2e/smoke.mjs` runs a Playwright check against a sandbox app (tabs, collapsed section with a repeater, modal, infolist, SPA navigation, console errors).

## License

MIT. See [LICENSE.md](LICENSE.md).
