# Altlieferinger

Neue Website mit Headless CMS für die Altlieferinger. Ersetzt die Joomla-3.10-Website.

| Ordner | Inhalt |
| --- | --- |
| `backend/` | CMS, Import und JSON-API (Laravel 13, Filament 5, PHP 8.4, MySQL 8) |
| `frontend/` | Öffentliche Website in PHP, liest nur die API |
| `docs/` | [Architektur](docs/architektur.md), [Migration](docs/migration.md), [GitHub](docs/github.md) |
| `images/` | Lokale Kopie des Bilderordners, wird nicht eingecheckt |

## Wo liegen die Konfigurationsdateien

Die `.env` gehört **nicht** in den Webspace. Sie liegt in einem Ordner außerhalb beider Dokumentenwurzeln:

```text
/srv/altlieferinger/
  shared/
    backend.env          ← hier, nicht in backend/
    frontend.env         ← hier, nicht in frontend/
    images/              bisheriger Joomla-Ordner images/
    storage/             Logs, Cache, Sitzungen
  releases/20260101.../  fertige Programme (nur public/ ist öffentlich)
  current -> releases/...
```

Webserver zeigen ausschließlich auf `<DEPLOY_PATH>/current/backend/public` und `<DEPLOY_PATH>/current/frontend/public`. Alles andere (`app/`, `config/`, `vendor/`, `storage/`, die `.env`) liegt darüber und ist von außen nicht erreichbar.

Schutzregeln in den `.htaccess`-Dateien unter `public/` sperren zusätzlich Dateien, die mit einem Punkt beginnen, und alles mit den Endungen `.env`, `.md`, `.sql`, `.sh`, `.bak`, `composer.json` und `composer.lock`. Zusätzlich im Webserver eine Grundregel setzen: Dateien mit `.env`-Endung oder Punkt-Präfix werden abgelehnt.

Kurz: `.env.example` liegt im Repository und ist öffentlich, die echte `.env` liegt auf dem Server außerhalb des Webroots und wird nie eingecheckt.

## Lokal starten

Voraussetzung: Docker mit Compose. Die Kopiervorgänge legen die `.env` für die Entwicklung an; sie bleibt im `.gitignore`.

```bash
cp .env.example .env
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env
docker compose up -d --build
docker compose exec -u 1000 backend composer install
docker compose exec -u 1000 backend php artisan key:generate
docker compose exec -u 1000 backend php artisan migrate --seed
docker compose exec -u 1000 backend php artisan cms:admin mail@example.org "Dein Name"
```

- Website: http://localhost:8080
- CMS: http://localhost:8000/admin

`composer install` erzeugt beim ersten Mal `backend/composer.lock`. **Diese Datei einchecken**, das Deployment verlangt sie.

Bilder vom bisherigen Server nach `images/` kopieren, danach importieren:

```bash
docker compose exec -u 1000 backend php artisan joomla:import --dry-run
docker compose exec -u 1000 backend php artisan joomla:import
docker compose exec -u 1000 backend php artisan galleries:sync --thumbs
```

## Tests

```bash
docker compose exec -u 1000 backend php artisan test
```

## Deployment

Benötigt werden PHP 8.4 (Erweiterungen intl, gd, pdo_mysql, curl, exif, zip), MySQL 8, Apache mit mod_rewrite, SSH und zwei Adressen.

| Adresse | DocumentRoot |
| --- | --- |
| `www.altlieferinger.at` | `<DEPLOY_PATH>/current/frontend/public` |
| `cms.altlieferinger.at` | `<DEPLOY_PATH>/current/backend/public` |

Einmalig auf dem Server anlegen:

```text
<DEPLOY_PATH>/shared/backend.env     aus backend/.env.example
<DEPLOY_PATH>/shared/frontend.env    aus frontend/.env.example
<DEPLOY_PATH>/shared/images/         bisheriger Bilderordner
<DEPLOY_PATH>/shared/pdfs/           bisheriger Ordner pdfs/
```

In `backend.env` für den Betrieb setzen: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `FRONTEND_URL`, `MEDIA_ROOT=<DEPLOY_PATH>/shared/images`, `MEDIA_URL=https://www.altlieferinger.at/images`, die Datenbankwerte und `SESSION_SECURE_COOKIE=true`. Den Schlüssel erzeugt `php artisan key:generate --show`.

In `frontend.env`: `API_URL=https://cms.altlieferinger.at/api/v1` und `SITE_URL=https://www.altlieferinger.at`.

Danach auf GitHub unter **Actions → Deployment → Run workflow** starten. Zurück zur vorigen Version: den Link `current` auf den älteren Ordner in `releases/` setzen. Datenbankänderungen macht das nicht rückgängig, daher vor jedem Deployment die Datenbank sichern.

Webserver und PHP müssen `shared/storage`, `shared/images` und `current/frontend/cache` beschreiben dürfen.
