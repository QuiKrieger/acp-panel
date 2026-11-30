# Pixel Lounge – Gaming-Community-Portal in PHP

Ein schlankes, selbst gehostetes Portal für Spieler: Mitglieder tragen ihre **Konsolen** ein und pflegen eine
**Spiele-Bibliothek** („spiele ich gerade“, „will ich spielen“, „durchgespielt“, „abgebrochen“),
finden andere Mitglieder und tauschen sich im **Forum** aus. Dazu gibt es News, Guides und
einen Admin-Bereich.

Das Layout folgt dem klassischen Portal-Aufbau (Kopfleiste oben, Navigation links, Inhalt rechts, Footer),
ist aber modern umgesetzt: Karten, Icons, Farbverläufe, **heller und dunkler Modus** (folgt dem Gerät), responsive;
auf dem Handy wird die Navigation zur Wischleiste.

- PHP 8.1+ (getestet mit 8.3), **ohne Framework**, ohne Composer
- SQLite (Standard, keine Einrichtung) oder MySQL/MariaDB
- Deutsche Oberfläche, keine externen Skripte, Schriften oder Tracker

## Screenshots

Im Ordner `docs/screenshots`.

## Schnellstart

```bash
cp .env.example .env            # Name, Datenbank usw. anpassen
php bin/install.php --username=admin --email=du@example.com
# Das Admin-Passwort wird einmalig angezeigt (oder per ACP_ADMIN_PASSWORD vorgeben).

php -S 127.0.0.1:8080 -t public public/index.php
```

Dann `http://127.0.0.1:8080` öffnen. Der Admin meldet sich unter `/login` an, Mitglieder registrieren sich unter `/registrieren`.

### Produktivbetrieb

- **Nur `public/` ist Web-Root.** Beispiel: `config/nginx.example.conf`; für Apache liegt eine `.htaccess` bei.
- `.env` und `storage/` liegen außerhalb des Web-Roots und werden nie ausgeliefert.
- Hinter HTTPS betreiben; bei Reverse-Proxy `TRUST_PROXY=true` setzen.
- `APP_DEBUG=false` lassen. `storage/` muss für den Webserver beschreibbar sein.

## Funktionen

| Bereich | Inhalt |
|---|---|
| Öffentlich | Startseite mit Statistik, News, Guides, Links, Team |
| Mitglieder | Registrierung ohne E-Mail, Profil mit Spielername und „Über mich“, **Konsolen/Plattformen**, **Bibliothek** mit vier Status, Mitgliederliste mit Suche, Spielekatalog („wer spielt das noch?“), **Forum** mit Themen und Antworten, Konto löschen |
| Admin | Dashboard, News/Guides, Kategorien, Links, Foren, Plattformen, Benutzer, Audit-Log |
| Rollen | **member** (Community), **editor** (eigene Beiträge), **admin** (alles, moderiert das Forum) |

Community-Seiten (Forum, Mitglieder, Spiele, Profile) sind nur für angemeldete Mitglieder sichtbar.
Texte nutzen eine kleine, sichere Formatierung: Leerzeile = Absatz, `**fett**`, `*kursiv*`, `` `Code` ``, Listen mit `- `, Links als `https://…`.

## Sicherheit

| Maßnahme | Umsetzung |
|---|---|
| SQL-Injection | ausschließlich PDO mit echten Prepared Statements |
| XSS | alles wird beim Ausgeben escaped; die Formatierung escaped zuerst und erzeugt nur feste Tags; strikte CSP ohne Inline-Skripte |
| CSRF | zentral im Router für jede POST-Anfrage (Token + `Sec-Fetch-Site`/`Origin`); Änderungen nur per POST |
| Zugriffsschutz | jede Route nennt ihre Stufe (`public`/`auth`/`staff`/`admin`); Mitglieder kommen nie in den Admin-Bereich; fremde Bibliothekseinträge und Beiträge sind nicht erreichbar (kein IDOR) |
| Passwörter | Argon2id mit automatischem Rehash, Mindestlänge 10 |
| Brute Force | Sperre nach 5 Fehlversuchen je Konto / 20 je IP in 15 Min.; Timing-Angleichung bei unbekannten Benutzern |
| Registrierung | höchstens 5 neue Konten pro IP und Stunde (`REGISTER_LIMIT_PER_HOUR`), reservierte Namen, eindeutige Spielernamen |
| Forum | Pause von 15 Sekunden zwischen Beiträgen, Längenlimits, Löschen nur durch Autor oder Admin, Moderation im Audit-Log |
| Sessions | HttpOnly, SameSite=Strict, Secure unter HTTPS, strict mode, neue ID bei Login/Registrierung/Passwortwechsel, Leerlauf 30 Min., max. 8 Std.; Besucher ohne Login bekommen kein Cookie |
| Uploads | nur Vorschaubilder, nur Team; außerhalb des Web-Roots, zufällige Dateinamen, Inhaltsprüfung (JPEG/PNG/GIF/WebP), `nosniff` |
| Datenschutz | Login-Namen sind nie öffentlich, nur der Spielername; keine E-Mail nötig; Mitglieder können ihr Konto selbst löschen |
| Header | CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, HSTS unter HTTPS, `no-store` bei Login und Admin |

### Tests

`tests/smoke.sh` prüft 166 Punkte (Seiten, CSRF, XSS, Entwürfe, Upload-Abweisungen, Rechte, Registrierung,
Bibliothek, Forum, Moderation, Konto löschen, Sperre). Es braucht bash, curl und python3 und darf nur
gegen eine frische Test-Datenbank laufen, nie gegen eine echte Installation. Der Kopf der Datei zeigt die Befehle.

## Bekannte Einschränkungen

- Die Kontosperre pro Benutzer kann missbraucht werden, um ein Konto kurz zu sperren (bewusster Kompromiss).
- Die IP-Erkennung nutzt nur `REMOTE_ADDR`.
- Kein 2FA, kein Passwort-Reset per E-Mail, keine E-Mail-Bestätigung, keine privaten Nachrichten, keine Beiträge bearbeiten (nur löschen).
- Das MySQL-Schema liegt bei, wurde aber nicht gegen einen echten MySQL-Server getestet; getestet wurde mit SQLite.

## Anpassen

- Name und Untertitel: `SITE_NAME` und `SITE_TAGLINE` in `.env`.
- Farben und Layout: `public/assets/style.css` (Variablen am Anfang).
- Konsolen/Plattformen und Foren: im Admin-Bereich unter „Plattformen“ und „Foren“.
- Inhaltstypen: `src/Content.php`. Texte: `templates/`.

## Herkunft

Das Layout ist von klassischen Community-Portalen der 2000er inspiriert. Der gesamte Code ist neu geschrieben
und enthält keinen Code aus älteren Projekten.

## Lizenz

MIT, siehe `LICENSE`. Bitte `<your name>` durch den eigenen Namen ersetzen.
