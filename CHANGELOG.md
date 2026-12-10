# Changelog

## 1.0.2 — 2026-12-10

Maintenance: prebuilt assets rebuilt with esbuild 0.28.2; Playwright 1.65.2 (end-to-end tests) and actions/checkout v7 (CI). No changes to the PHP code or to behaviour.

## 1.0.1 — 2026-12-09

Maintenance: CI actions pinned to commit SHAs, Dependabot, security policy. No code changes.

## 1.0.0 — 2026-11-28

First release. Requires Filament 4.16+ or 5.11+.

- `MapPicker` form field: click, drag or type the point; one JSON column or separate latitude/longitude columns.
- `LocationPicker` form field: address search with keyboard support, the address of the picked point written to a field, "use my location".
- `GeoJsonPicker` form field: draw, edit, drag and remove markers, lines, polygons and rectangles; GeoJSON validation and a shape limit.
- `MapColumn` table column, `MapEntry` and `GeoJsonEntry` infolist entries.
- Maps are created when they become visible and resized on every layout change: hidden tabs, collapsed sections, repeaters, modals, slide-overs and SPA mode.
- Server-side geocoding (Photon by default) with caching and per-user rate limiting; custom providers through the `Geocoder` interface; `FakeGeocoder` for tests.
- Leaflet with OpenStreetMap tiles, no API key, prebuilt assets loaded only where used.
- English and Polish translations.
