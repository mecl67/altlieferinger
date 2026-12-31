# Migration aus Joomla 3.10

## Ablauf

1. Datenbank und Dateien der alten Website sichern.
2. `images/` und `pdfs/` unverändert übernehmen. Einige Artikel verlinken Protokolle unter `/pdfs/`.
3. `php artisan joomla:import --dry-run` ausführen und das Protokoll in `storage/logs/` prüfen.
4. `php artisan joomla:import` ausführen.
5. `php artisan galleries:sync --thumbs` erzeugt Vorschaubilder in `images/_thumbs/`. Originale bleiben unverändert.
6. Im CMS Menüs, Übersichten und die Startseitentexte prüfen.

Optionen: `--source=<URL oder Datei>` und `--force` (überschreibt auch im CMS bearbeitete Artikel).

## Verhalten

- **Probelauf:** Der gesamte Import läuft in einer Transaktion und wird zurückgerollt.
- **Wiederholbar:** Vorhandene Artikel werden über `legacyId` erkannt. Im CMS bearbeitete Artikel bleiben unverändert.
- **IDs:** Sortiert nach alter ID, beginnend bei 1000.
- **Zeiten:** Joomla speichert UTC, das CMS zeigt Wiener Zeit.
- **HTML:** Bleibt erhalten. Importierte Artikel werden im CMS deshalb als HTML bearbeitet, neue im visuellen Editor.
- **Galerien:** `{gallery}ordner{/gallery}` wird zu `[[galerie:ID]]`, die Website setzt dort die Diashow ein. Optionen wie `sort=1,limit=1` werden gespeichert, aber nicht angewendet: Es erscheinen immer alle Bilder.
- **Links:** `index.php?…view=article&id=…` und Kategorie-Links werden umgeschrieben, `images/…` bleibt. Nicht auflösbare Links bleiben stehen und kommen ins Protokoll.

## Bitte prüfen

- **`Itemid`-Links:** Der Export enthält keine Joomla-Menüpunkte. Die Zuordnung in `backend/config/cms.php` stammt aus den Linktexten. Itemid 130 („Informationen“) ist offen.
- **Entwürfe:** Artikel 1 (Joomla-Beispiel) und 12 (Jahresberichte, bisher nur für Registrierte) werden nicht veröffentlicht. Einstellbar über `JOOMLA_DRAFT_IDS`.
- **Termine:** Sie sind nicht im Export und müssen im CMS eingetragen werden.
- **Exportdatei:** `joomla_export.json` ist öffentlich abrufbar und enthält E-Mail-Adressen. Nach dem Import vom Server löschen.
