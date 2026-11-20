# Wydanie Filament Maps — lista kroków

Stan: 2026-11-20. Kod gotowy (rdzeń i Pro), testy zielone na Filament 4.16.4 i 5.11.4.
Kroki oznaczone **[W]** robi właściciel (konta, publikacja), **[C]** — Claude.

## 0. Decyzje przed wydaniem [W]

- Model: Pro płatne czy wszystko darmowe (patrz `KATALOG-FILAMENT.md`, sekcja „Konkurencja”).
- Jeśli płatne: platforma (Anystack / Privato — **obie zostawiają Ciebie jako sprzedawcę**: faktury i VAT
  po Twojej stronie; to pytanie do księgowej), cena, warunki licencji (projekt / bez limitu, okres aktualizacji).

## 1. Repozytoria [W]

```bash
cd /Volumes/NextCloud/Syncthing/files/Projects/FilamentMaps
git remote add origin https://github.com/certles/FilamentMaps.git   # jeśli jeszcze nie ma
git push -u origin main
cd ../FilamentMapsPro
gh repo create certles/FilamentMapsPro --private --source . --push
```

## 2. Sprawdzenie przed tagiem [C]

```bash
cd Projects/FilamentMaps && npm run build && vendor/bin/pest            # 28 testów
cd ../FilamentMapsPro && npm run build && vendor/bin/pest               # 37 testów
# e2e na obu sandboxach (8930 = Filament 5, 8931 = Filament 4):
node tests/e2e/smoke.mjs      # FilamentMaps, 24/24
node tests/e2e/pro-smoke.mjs  # FilamentMapsPro, 18/18
git status   # czysto; resources/dist zbudowane i zacommitowane
```

CI rdzenia (GitHub Actions, PHP 8.2–8.5 × Filament 4/5) musi być zielone po pushu.

## 3. Wydanie rdzenia

1. [W] Repo `certles/FilamentMaps` → publiczne (Settings → Change visibility).
2. [C] `git tag v1.0.0 && git push origin v1.0.0` (CHANGELOG: zmienić „unreleased” na datę).
3. [W] packagist.org → Submit → `https://github.com/certles/FilamentMaps` (logowanie przez GitHub; webhook
   GitHub → Packagist ustawia się automatycznie przy logowaniu przez GitHub).
4. [C] Sprawdzić: `composer require certles/filament-maps` w czystym projekcie, `php artisan filament:assets`,
   pole działa; archiwum dist bez `art/`, `tests/`, `bin/` (`.gitattributes`).

## 4. Wydanie Pro (jeśli płatne)

1. [C] `composer.json` Pro: `"certles/filament-maps": "^1.0"` zamiast `@dev`, usunąć repozytorium `path`;
   CI dla Pro (rdzeń z Packagist); tag `v1.0.0`.
2. [W] Produkt w Anystack/Privato połączony z `certles/FilamentMapsPro`, cena, kanał wydań.
3. [C] W README Pro: dokładna instrukcja dodania prywatnego repozytorium Composera z platformy.

## 5. Katalog Filamenta [W]

`https://filamentphp.com/author` (logowanie GitHubem) → nowa wtyczka. Teksty i obraz: `KATALOG-FILAMENT.md`,
`art/cover.jpg` (2560×1440). Dla płatnej: przełącznik „Paid plugin” + ID produktu z Anystack/Privato.

## 6. Po wydaniu [C]

- Sprawdzić stronę wtyczki w katalogu i README na Packagist (obrazy z `raw.githubusercontent.com` działają
  dopiero, gdy repo jest publiczne).
- Notatka w pamięci: data wydania, kryterium stopu (koniec stycznia 2027).

## Narzędzia

- `bin/record-demos.mjs` — nagrywa GIF-y do `art/` z sandboxa (ffmpeg, prawdziwe kafelki OSM).
- `bin/make-cover.mjs` — `art/cover.jpg` 2560×1440.
- Sandboxy: `~/dev/filament-maps-sandbox` (v5, port 8930), `~/dev/filament-maps-sandbox-v4` (v4, port 8931);
  logowanie testowe w `database/seeders/DatabaseSeeder.php`; FakeGeocoder w `AppServiceProvider` (env local).
