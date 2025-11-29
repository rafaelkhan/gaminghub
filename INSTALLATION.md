# Schritt-für-Schritt Installation für XAMPP

## Voraussetzungen
- XAMPP ist installiert und läuft
- Projekt liegt in `C:\xampp\htdocs\gaminghub\`

## Schritt 1: XAMPP starten

1. Öffnen Sie das **XAMPP Control Panel**
2. Starten Sie **Apache** (klicken Sie auf "Start")
3. Starten Sie **MySQL** (klicken Sie auf "Start")
   - Beide sollten grün werden

## Schritt 2: Datenbank erstellen

### Option A: Über phpMyAdmin (empfohlen)

1. Öffnen Sie Ihren Browser
2. Gehen Sie zu: **http://localhost/phpmyadmin**
3. Klicken Sie oben auf den Tab **"SQL"**
4. Öffnen Sie die Datei `database.sql` aus dem Projektordner
5. Kopieren Sie den **gesamten Inhalt** der Datei
6. Fügen Sie den Inhalt in das SQL-Feld in phpMyAdmin ein
7. Klicken Sie auf **"Ausführen"** (oder "Go")
8. ✅ Die Datenbank sollte jetzt erstellt sein mit allen Tabellen und Beispieldaten

### Option B: Manuell über phpMyAdmin

1. Öffnen Sie: **http://localhost/phpmyadmin**
2. Klicken Sie links auf **"Neu"** oder **"New"**
3. Geben Sie als Datenbankname ein: **`gaminghub`**
4. Wählen Sie als Kollation: **`utf8mb4_unicode_ci`**
5. Klicken Sie auf **"Erstellen"**
6. Wählen Sie die neue Datenbank `gaminghub` aus
7. Klicken Sie auf den Tab **"Importieren"** oder **"Import"**
8. Klicken Sie auf **"Datei auswählen"**
9. Wählen Sie die Datei `database.sql` aus Ihrem Projektordner
10. Klicken Sie auf **"Ausführen"** oder **"Go"**

## Schritt 3: Konfiguration prüfen

1. Öffnen Sie die Datei **`config.php`** im Projektordner
2. Prüfen Sie folgende Zeilen (sollten so aussehen):

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gaminghub');
define('DB_USER', 'root');
define('DB_PASS', '');
```

3. ✅ Falls Sie kein MySQL-Passwort gesetzt haben, ist das korrekt
4. ⚠️ Falls Sie ein MySQL-Passwort haben, ändern Sie `DB_PASS` entsprechend

## Schritt 4: Projekt testen

1. Öffnen Sie Ihren Browser
2. Gehen Sie zu: **http://localhost/gaminghub/**
3. ✅ Die Homepage sollte erscheinen

## Schritt 5: Ersten Login testen

1. Klicken Sie auf **"Anmelden"** (oben rechts)
2. Verwenden Sie die Standard-Admin-Daten:
   - **Benutzername:** `admin`
   - **Passwort:** `admin123`
3. ✅ Sie sollten eingeloggt sein und das Admin-Panel sehen können

## Schritt 6: Upload-Verzeichnisse prüfen

Die Upload-Verzeichnisse werden automatisch erstellt beim ersten Upload. Falls Sie sie manuell erstellen möchten:

1. Erstellen Sie im Projektordner:
   - `uploads/videos/`
   - `uploads/avatars/`

## Schritt 7: Test-User erstellen

1. Klicken Sie auf **"Abmelden"**
2. Klicken Sie auf **"Registrieren"**
3. Erstellen Sie einen Test-Account:
   - Benutzername: z.B. `testuser`
   - E-Mail: z.B. `test@test.de`
   - Passwort: mindestens 6 Zeichen
4. ✅ Sie sollten sich jetzt anmelden können

## Schritt 8: Ersten Clip hochladen

1. Melden Sie sich mit Ihrem Test-User an
2. Klicken Sie auf **"Clip hochladen"**
3. Füllen Sie das Formular aus:
   - Titel: z.B. "Mein erster Clip"
   - Spiel: Wählen Sie eines der Beispiele (z.B. "Counter-Strike 2")
   - Beschreibung: z.B. "Ein cooler Moment"
   - Video: Wählen Sie eine MP4-Datei (max. 50 MB)
4. Klicken Sie auf **"Hochladen"**
5. ✅ Der Clip sollte jetzt auf der Homepage erscheinen

## Schritt 9: Admin-Panel testen

1. Melden Sie sich als Admin an (`admin` / `admin123`)
2. Klicken Sie auf **"Admin Panel"**
3. ✅ Sie sollten Statistiken und Tabs sehen:
   - Alle Clips
   - Gesperrte Clips
   - Alle Reviews
   - Gesperrte Reviews
   - Spiele verwalten
   - Benutzer verwalten

## Wichtige Hinweise

### ⚠️ Sicherheit
- **Ändern Sie das Admin-Passwort** nach dem ersten Login!
- Die Standard-Datenbankverbindung (`root` ohne Passwort) ist nur für lokale Entwicklung geeignet

### 🔧 Häufige Probleme

**Problem:** "Database connection failed"
- ✅ Prüfen Sie, ob MySQL in XAMPP läuft
- ✅ Prüfen Sie die Datenbankverbindung in `config.php`
- ✅ Prüfen Sie, ob die Datenbank `gaminghub` existiert

**Problem:** "Upload-Verzeichnis nicht gefunden"
- ✅ Die Verzeichnisse werden automatisch erstellt
- ✅ Falls nicht: Erstellen Sie manuell `uploads/videos/` und `uploads/avatars/`

**Problem:** "Seite nicht gefunden" (404)
- ✅ Prüfen Sie, ob Apache läuft
- ✅ Prüfen Sie die URL: `http://localhost/gaminghub/` (nicht `gaminghub/index.php`)

**Problem:** "Video wird nicht angezeigt"
- ✅ Prüfen Sie, ob die Datei wirklich hochgeladen wurde (in `uploads/videos/`)
- ✅ Prüfen Sie die Dateiformate (nur MP4 und WebM)

### 📁 Projektstruktur nach Installation

```
C:\xampp\htdocs\gaminghub\
├── config.php
├── database.sql
├── index.php
├── login.php
├── register.php
├── upload.php
├── video.php
├── dashboard.php
├── games.php
├── profile.php
├── admin.php
├── includes/
│   ├── header.php
│   └── footer.php
└── uploads/
    ├── videos/        (wird automatisch erstellt)
    └── avatars/       (wird automatisch erstellt)
```

## Fertig! 🎉

Ihre Anwendung sollte jetzt vollständig funktionieren. Sie können:
- ✅ Clips hochladen und ansehen
- ✅ Spiele bewerten
- ✅ Clips liken
- ✅ Als Admin moderieren

Viel Erfolg mit Ihrem Gaming Highlight & Review Hub!

