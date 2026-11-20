# Katalog wtyczek Filamenta — materiały do zgłoszenia

Formularz: `https://filamentphp.com/author` (logowanie przez GitHub — konto właściciela).
Obraz: `art/cover.jpg` (2560×1440). Dokumentacja: README w repo.

## Wpis: Filament Maps (darmowy)

- **Name:** Filament Maps
- **Package:** `certles/filament-maps`
- **GitHub:** https://github.com/certles/FilamentMaps
- **Docs URL:** https://github.com/certles/FilamentMaps#readme
- **Versions:** 4.x, 5.x
- **Categories (propozycja):** Form Field, Table Column, Infolist Entry
- **Dark mode:** yes · **Translations:** yes (en, pl)
- **Short description:**
  Map fields that keep working in tabs, modals, repeaters and SPA mode: location picker, table column and infolist entry. OpenStreetMap, no API key.
- **Long description:**
  Filament Maps adds a location picker form field, a map table column and a map infolist entry. Maps are created only when they become visible and resize on every layout change, so they work in hidden tabs, collapsed sections, repeaters, modals, slide-overs and SPA mode. Store a point in one JSON column or in separate latitude and longitude columns. Leaflet with OpenStreetMap tiles, no API key, no build step. Tested in the browser on Filament 4 and 5.

## Wpis: Filament Maps Pro (jeśli płatny)

- **Name:** Filament Maps Pro
- **Versions:** 4.x (4.16+), 5.x (5.11+)
- **Categories (propozycja):** Form Field, Infolist Entry
- **Short description:**
  Address search with reverse geocoding and GeoJSON drawing for Filament Maps. Geocoding runs on your server with caching and rate limiting.
- **Long description:**
  Adds a location picker with address search, a "use my location" button and the picked point's address written to a field of your choice, plus a field for drawing polygons, rectangles, lines and markers saved as GeoJSON, and an infolist entry that shows them. Geocoding runs on your server, so provider keys never reach the browser; results are cached and users are rate limited. Photon (OpenStreetMap) by default, or plug in your own provider.

## Konkurencja (stan 2026-11-20, Packagist)

| Paczka | Pobrania / mies. | Filament 5 | Licencja | Co ma |
|---|---:|---|---|---|
| cheesegrits/filament-google-maps | 64 318 | tylko `v5.x-dev` | MIT | Google Maps, geokodowanie, widżety |
| dotswan/filament-map-picker | 41 420 | **nie** (3.x, 4.x) | MIT | OSM, rysowanie GeoMan, GeoJSON |
| eduardoribeirodev/filament-leaflet | 11 597 | tak | MIT | wyszukiwanie, rysowanie, GeoJSON, MapColumn, MapEntry, MapWidget |
| fahiem/filament-pinpoint | 4 290 | tak | MIT | Google/Leaflet, wyszukiwanie, adres z punktu, infolista |
| afsakar/filament-leaflet-map-picker | 1 514 | ? | MIT | Leaflet picker |

Wniosek: zapotrzebowanie na mapy jest duże, ale funkcje Pro (wyszukiwanie, adres z punktu, rysowanie)
są już dostępne za darmo. Wyróżnik naszej paczki: niezawodność w zakładkach/modalach/repeaterach/SPA
(testy w przeglądarce na v4 i v5), geokodowanie po stronie serwera (cache, limit, ukryte klucze),
stabilne wsparcie Filament 5 — czego dwie najpopularniejsze paczki nie mają.
