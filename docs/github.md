# GitHub einrichten

## Repository anlegen

Auf GitHub ein leeres, privates Repository `mecl67/altlieferinger` anlegen (ohne README), dann im Projektordner:

```bash
git init -b main
git add .
git commit -m "Neue Website mit Headless CMS"
git remote add origin git@github.com:mecl67/altlieferinger.git
git push -u origin main
git switch -c develop
git push -u origin develop
```

## Branches

- `main`: Stand der Live-Website, Änderungen nur über Pull Requests
- `develop`: laufende Entwicklung
- `feature/…`, `fix/…`: einzelne Änderungen, Pull Request nach `develop`

Für `main` eine Schutzregel anlegen: Pull Request verlangen, Prüfung `test` muss bestehen, kein Force-Push. Bei privaten Repositories hängt die Verfügbarkeit vom GitHub-Tarif ab.

## Secrets

Eine Umgebung `production` anlegen und dort eintragen:

| Secret | Inhalt |
| --- | --- |
| `SSH_HOST`, `SSH_USER` | Server und Benutzer |
| `SSH_PORT` | Optional, sonst 22 |
| `SSH_PRIVATE_KEY` | Eigener Schlüssel nur für das Deployment |
| `SSH_KNOWN_HOSTS` | Ausgabe von `ssh-keyscan <server>`, Fingerabdruck beim Hoster prüfen |
| `DEPLOY_PATH` | Absoluter Pfad ohne Slash am Ende |

Optionale Variable `PHP_BIN`: Pfad zu PHP 8.4, falls `php` auf dem Server eine andere Version ist. Datenbankpasswort und `APP_KEY` liegen nur auf dem Server.

## Checkliste vor dem Umstieg

- [ ] CI ist grün, `backend/composer.lock` ist eingecheckt
- [ ] Keine `.env` im Repository
- [ ] Sicherung von Datenbank und Dateien liegt vor
- [ ] Import-Probelauf ohne ungeklärte Warnungen
- [ ] Startseite, Menüs, Galerien und Termine auf Handy und Desktop geprüft
- [ ] Stichprobe alter Adressen leitet mit 301 weiter
- [ ] HTTPS für beide Adressen aktiv, `APP_DEBUG=false`
- [ ] Impressum und Datenschutzerklärung an die neue Website angepasst
- [ ] `joomla_export.json` vom Server gelöscht
