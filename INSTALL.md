# Installationsanleitung - Rückmeldeplattform

## Voraussetzungen
- PHP 7.4 oder höher
- MySQL / MariaDB
- Webserver (Apache / Nginx)

## Installation

1. **Datenbank vorbereiten:**
   - Erstellen Sie eine neue Datenbank, z. B. `bjw_complaints`.
   - Importieren Sie die Datei `complaints/sql/schema.sql`.

2. **Konfiguration:**
   - Öffnen Sie `complaints/includes/db.php`.
   - Passen Sie die Datenbankverbindungsdaten (`$db_host`, `$db_name`, `$db_user`, `$db_pass`) an.

3. **E-Mail-Einrichtung:**
   - Die E-Mail-Logik befindet sich in `complaints/includes/mailer.php`.
   - Standardmäßig wird `mail()` verwendet.
   - Für SMTP (empfohlen) ist eine beispielhafte Integration mit PHPMailer im Code vorbereitet und auskommentiert.

4. **Integration:**
   - Der öffentliche Bereich ist unter `complaints/public/index.php` erreichbar.
   - Der Admin-Bereich befindet sich unter `complaints/admin/login.php`.
   - Standard-Admin: `admin` / `admin123` (Bitte nach dem ersten Login ändern!).

## Ordnerstruktur
- `/complaints`
  - `/public`: Öffentlich zugängliche Dateien (Formular, Assets).
  - `/admin`: Geschützter Verwaltungsbereich.
  - `/includes`: Backend-Logik, DB-Verbindung, Funktionen.
  - `/sql`: Datenbank-Schema.

## Funktionen
- Mehrstufiges, geführtes Meldeformular.
- Automatische Priorisierung basierend auf Kategorie und Schlagworten.
- Erfassung technischer Metadaten (Gerätetyp, OS, Browser, etc.).
- Admin-Dashboard mit Filtern und Statistiken.
- Export-Funktion (CSV).
- E-Mail-Benachrichtigungen an Fachbereiche und Melder.
