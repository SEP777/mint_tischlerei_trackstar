# Trackstar – Anfragen-Tracker für die Tischlerei Brinkmann

Prototyp für die MintCode-Testaufgabe. Ziel: **Keine Kundenanfrage bleibt mehr liegen.**
Jede offene Anfrage hat genau einen Zuständigen (oder steht rot unter „Niemand zuständig“), einen nächsten Schritt und ein Fälligkeitsdatum.

> Stand: Grundgerüst. Die vollständige README mit Entscheidungen, Annahmen usw. folgt.

## Starten (unter 5 Minuten)

Voraussetzungen: PHP 8.3+, Composer, Node 20+.

```bash
composer setup        # installiert alles, legt die SQLite-DB an und lädt Beispieldaten
php artisan serve     # → http://127.0.0.1:8000
```

Beispieldaten zurücksetzen: `php artisan migrate:fresh --seed` · Tests: `php artisan test`

## Technik

Laravel 13 + Vue 3 über Inertia (der Standardweg von Laravel für Vue, ohne separate API), SQLite, ein schlichtes Stylesheet ohne CSS-Framework.

| Wo | Was |
|---|---|
| `app/Models/Inquiry.php` | Anfrage, Kanäle, Status, Filter (offen, überfällig, Suche) |
| `app/Http/Controllers/InquiryController.php` | Übersicht |
| `database/seeders/DatabaseSeeder.php` | Beispieldaten (Fälligkeiten relativ zu heute) |
| `resources/js/pages/` | Seiten (Vue) |
| `resources/js/helpers.js` | Fälligkeit als Text („seit 2 Tagen“, „heute“) |
| `docs/mockups/` | Klickfreie HTML-Mockups + Screenshots |
