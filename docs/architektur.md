# Architektur

## Empfehlung: Laravel 13 mit Filament 5

Laravel liefert API, Datenbankschema und Import, Filament die Redaktionsoberfläche. Beides ist quelloffen und läuft mit PHP 8.4 und MySQL 8.

| Anforderung | Umsetzung |
| --- | --- |
| Menüs | Beliebig viele, zwei Ebenen, Ziel ist Übersicht, Artikel oder als Ausnahme ein externer Link |
| Galerien | Eigene Entität je Bilderordner, Sammel-Upload, Diashow als Frontend-Komponente ohne Fremdbibliothek |
| Kalender | Monatsansicht im CMS (Tag anklicken legt Termin an), Monatskalender und ICS-Abo auf der Website |
| IDs ab 1000 | Eigene Tabelle `articles` mit `AUTO_INCREMENT = 1000` |

Alternativen:

- **Drupal 11** bringt eine JSON-API mit. Inhalte teilen sich dort aber eine gemeinsame Node-ID, und Pflege und Updates sind für einen Verein aufwendiger.
- **Statamic** und **Craft CMS** sind komfortabel. Für mehrere Redaktionskonten ist jeweils eine kostenpflichtige Edition nötig.

Der Preis der Empfehlung: Das CMS ist Eigenentwicklung auf einem Framework. Updates von Laravel und Filament muss jemand einspielen. Dependabot schlägt sie vor, die Tests prüfen sie.

## Tabellen

| Tabelle | Zweck |
| --- | --- |
| `articles` | Titel, Slug, Status, Datum, Intro, Body, SEO, `legacy_id`, Hauptkategorie, Bilder |
| `authors`, `article_author` | Autoren, mehrere je Artikel |
| `categories`, `article_category` | Hierarchie über `parent_id` und `path`, weitere Kategorien |
| `overviews` | Übersichtsseiten: Kategorie, Galerien oder Termine |
| `menus`, `menu_items` | Menüs und Menüpunkte |
| `media` | Mediathek, Pfade relativ zu `images/` |
| `galleries`, `gallery_images` | Galerie je Ordner, Reihenfolge und Bildtexte |
| `events`, `event_categories` | Termine |
| `legacy_mappings` | Alte ID → neue ID für Artikel, Kategorien, Autoren |
| `redirects` | Weiterleitungen einzelner Pfade |
| `settings`, `users` | Einstellungen, Redaktionskonten |

Terminfelder in Datenbank und API:

| API | Spalte |
| --- | --- |
| `name`, `ort` | `name`, `location` |
| `beginnzeit`, `ende` | `starts_at`, `ends_at` |
| `bild`, `kategorie` | `media_id`, `event_category_id` |
| `kontakt`, `beschreibung` | `contact`, `description` |
| `nachbericht` | `report_article_id` oder `report_url` |

## API

Nur lesend, Basis `/api/v1`. E-Mail-Adressen und Benutzernamen der Autoren werden nicht ausgegeben.

| Endpunkt | Inhalt |
| --- | --- |
| `/resolve?path=…` | Inhalt oder Weiterleitung zu einem Pfad |
| `/resolve?legacyId=…` | Weiterleitung zu einer alten Artikel-ID |
| `/site`, `/menus/{key}` | Einstellungen und Menüs |
| `/articles`, `/articles/{id}`, `/articles/legacy/{legacyId}` | Artikel; Filter `category`, `per_page`, `page` |
| `/categories`, `/authors`, `/overviews` | Listen |
| `/galleries`, `/galleries/{id}` | Galerien |
| `/events`, `/events/{id}`, `/events.ics` | Termine |
| `/sitemap` | Alle öffentlichen Pfade |

## Adressen

| Adresse | Ergebnis |
| --- | --- |
| `/news/mein-artikel-1042` | Artikel |
| `/news/alter-titel-1042` | 301 auf die aktuelle Adresse |
| `/47-altlieferingertag-2005` | 301, Auflösung über `legacy_mappings` |
| `/verein/13-was-wurde-aus` | 301, ebenso |
| `/index.php?option=com_content&view=article&id=22` | 301, ebenso |
| `/galerien/titel-5`, `/termine/titel-3` | Galerie, Termin |

`47-altlieferingertag-2005` sieht auch wie eine neue Adresse mit der ID 2005 aus. Deshalb gewinnt immer ein exakter Treffer aus alter ID und altem Slug.

## Farben

Kontrast nach WCAG, für normalen Text sind mindestens 4,5:1 nötig.

| Kombination | Farben | Kontrast |
| --- | --- | --- |
| Weiß auf Hauptfarbe | `#ffffff` / `#810102` | 10,8:1 |
| Weiß auf Hover-Farbe | `#ffffff` / `#5c0001` | 14,4:1 |
| Hauptfarbe auf heller Fläche | `#810102` / `#f7ecec` | 9,4:1 |
| Text auf Weiß | `#241a1a` / `#ffffff` | 17,0:1 |
| Nebentext auf Weiß | `#665756` / `#ffffff` | 6,9:1 |
| Nebentext auf heller Fläche | `#665756` / `#f7ecec` | 5,9:1 |

Vergangene Termine erscheinen mit `opacity: .72` und werden bei Fokus oder Mauszeiger voll sichtbar.
