# Trackstar – Anfragen-Tracker für die Tischlerei Brinkmann

Prototyp für die MintCode-Testaufgabe. Ziel: **Keine Kundenanfrage bleibt mehr liegen.**
Jede offene Anfrage hat genau einen Zuständigen (oder steht rot unter „Niemand zuständig“), einen nächsten Schritt und ein Fälligkeitsdatum.

> Stand: Übersicht, Anfrage erfassen, Textbausteine. Detailansicht und vollständige README folgen.

**Was es kann:** Login pro Mitarbeiter, Anfragen erfassen (mit Textbausteinen oder Freitext für den nächsten Schritt), Übersicht mit „Meine“, „Überfällig“, „Niemand zuständig“, Suche, Handyansicht, Textbausteine im Adminbereich pflegen.

**Qualität & Auslieferung:** Jeder Push läuft durch automatische Tests (gegen Postgres) und einen Docker-Build. Nur wenn alles grün ist, wird `main` automatisch auf den Server deployt (`.github/workflows/ci.yml`, Einrichtung in [docs/SERVER.md](docs/SERVER.md#schritt-6--automatisches-deployment-über-github-einmalig-einrichten)).

## Starten (unter 5 Minuten)

Einzige Voraussetzung: [Docker Desktop](https://www.docker.com/products/docker-desktop/) (bzw. Docker Engine unter Linux).

```bash
docker compose up -d --build     # erster Start dauert ein paar Minuten (Image wird gebaut)
```

→ **http://localhost:8080** – Datenbank, Tabellen und Beispieldaten werden beim ersten Start automatisch angelegt.

**Demo-Zugänge** (Passwort jeweils `trackstar`): `herr.brinkmann@tischlerei.test` (Inhaber), `sabine@tischlerei.test` (Büro), `thomas@tischlerei.test` (Monteur) – weitere: `jana@…`, `kai@…`.

| Aufgabe | Befehl |
|---|---|
| Stoppen | `docker compose down` |
| Nach Code-Änderung neu bauen | `docker compose up -d --build` |
| Alles zurücksetzen (inkl. Daten) | `docker compose down -v` |
| Auf einem Server mit Subdomain + HTTPS | siehe [docs/SERVER.md](docs/SERVER.md) |
| Anderer Port / eigenes DB-Passwort | `.env` neben `docker-compose.yml` mit `APP_PORT=8090` bzw. `DB_PASSWORD=…` |

Im Paket: PHP 8.3 mit Apache, Laravel 13, PostgreSQL 17. Ohne Docker (Entwicklung mit SQLite): `composer setup && php artisan serve`, Tests: `php artisan test`.

**Warum Apache im Container und keine VHost-Einrichtung beim Kunden?** Der Betrieb hat keine IT. Alles, was der Kunde selbst konfigurieren muss, ist eine Fehlerquelle. Deshalb bringt das Image seinen Webserver fertig konfiguriert mit (`docker/apache.conf`) und lauscht auf einem Port. Hat ein Kunde schon einen Nginx oder Apache (z. B. für HTTPS), leitet der nur auf diesen Port weiter, ganz ohne PHP-Konfiguration auf dem Host.

## Technik

Laravel 13 + Vue 3 über Inertia (der Standardweg von Laravel für Vue, ohne separate API), SQLite, ein schlichtes Stylesheet ohne CSS-Framework.

| Wo | Was |
|---|---|
| `app/Models/Inquiry.php` | Anfrage, Kanäle, Status, Filter (offen, überfällig, Suche) |
| `app/Http/Controllers/Auth/LoginController.php` | Anmelden / Abmelden (Laravel-Standard `Auth::attempt`) |
| `app/Http/Controllers/InquiryController.php` | Übersicht, Anfrage erfassen |
| `app/Http/Controllers/TextTemplateController.php` | Adminbereich Textbausteine |
| `lang/de/validation.php` | Deutsche Fehlermeldungen |
| `tests/Feature/` | Automatische Tests |
| `scripts/deploy.sh` | Update auf dem Server |
| `database/seeders/DatabaseSeeder.php` | Beispieldaten (Fälligkeiten relativ zu heute) |
| `resources/js/pages/` | Seiten (Vue) |
| `resources/js/helpers.js` | Fälligkeit als Text („seit 2 Tagen“, „heute“) |
| `Dockerfile`, `docker-compose.yml`, `docker/` | Image (PHP + Apache + App), Postgres, Start-Skript |
| `docs/mockups/` | Klickfreie HTML-Mockups + Screenshots |
