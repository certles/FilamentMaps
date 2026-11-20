# Wydanie Filament Maps — lista kroków

Decyzja właściciela 2026-11-20: **wszystko za darmo (MIT), jedna paczka** `certles/filament-maps`
(funkcje dawnego „Pro” scalone). Kroki **[W]** robi właściciel (konta, publikacja), **[C]** — Claude.

## 1. Repozytorium [W]

```bash
cd /Volumes/NextCloud/Syncthing/files/Projects/FilamentMaps
git remote add origin https://github.com/certles/FilamentMaps.git   # jeśli jeszcze nie ma
git push -u origin main
```

Repo `FilamentMapsPro` nie jest już potrzebne (kod przeniesiony; nie trzeba go zakładać na GitHubie).

## 2. Sprawdzenie przed tagiem [C]

```bash
npm run build && vendor/bin/pest     # 65 testów (Filament 4.16 i 5.11)
# e2e na sandboxach (8930 = Filament 5, 8931 = Filament 4):
node tests/e2e/smoke.mjs             # 24/24
node tests/e2e/geo-smoke.mjs         # 18/18
git status                           # czysto; resources/dist zbudowane i zacommitowane
```

CI (GitHub Actions, PHP 8.2–8.5 × Filament 4.16/5.11) musi być zielone po pushu.

## 3. Publikacja

1. [W] Repo `certles/FilamentMaps` → publiczne (Settings → Change visibility).
2. [C] CHANGELOG: „unreleased” → data; `git tag v1.0.0 && git push origin v1.0.0`.
3. [W] packagist.org → Submit → `https://github.com/certles/FilamentMaps` (logowanie przez GitHub).
4. [C] W czystym projekcie: `composer require certles/filament-maps`, `php artisan filament:assets`,
   pola działają; archiwum bez `art/`, `tests/`, `bin/`, `docs/` (`.gitattributes`).

## 4. Katalog Filamenta [W]

`https://filamentphp.com/author` (logowanie GitHubem) → nowa wtyczka. Teksty: `KATALOG-FILAMENT.md`,
obraz: `art/cover.jpg` (2560×1440).

## 5. Po wydaniu [C]

- Sprawdzić stronę wtyczki w katalogu i README na Packagist (obrazy z `raw.githubusercontent.com` działają
  dopiero, gdy repo jest publiczne).
- Pamięć: data wydania; kryterium oceny do końca stycznia 2027 (instalacje, gwiazdki, zgłoszenia).

## Narzędzia

- `bin/record-demos.mjs` — nagrywa GIF-y do `art/` z sandboxa (ffmpeg, prawdziwe kafelki OSM).
- `bin/make-cover.mjs` — `art/cover.jpg` 2560×1440.
- Sandboxy: `~/dev/filament-maps-sandbox` (v5, port 8930), `~/dev/filament-maps-sandbox-v4` (v4, port 8931);
  logowanie testowe w `database/seeders/DatabaseSeeder.php`; FakeGeocoder w `AppServiceProvider` (env local).
