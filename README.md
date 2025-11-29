# Gaming Highlight & Review Hub

Eine einfache Webanwendung zum Hochladen, Ansehen und Bewerten von Gaming-Highlight-Videos.

## Features

- **Video-Upload**: Nutzer können Gaming-Clips hochladen (MP4, WebM)
- **Bewertungssystem**: Spiele mit 1-5 Sternen und Text bewerten
- **Like-Funktion**: Clips liken, um beliebte Inhalte hervorzuheben
- **Suche & Filter**: Nach Clips und Spielen suchen
- **Profilverwaltung**: Avatar-Upload und Profilbearbeitung
- **Admin-Panel**: Moderation von Clips, Reviews und Benutzern
- **Spieleverwaltung**: Admin kann Spiele hinzufügen, bearbeiten und löschen

## Technologien

- **Frontend**: HTML5, CSS3, Bootstrap 5
- **Backend**: PHP (Sessions, Form-Handling, File-Upload)
- **Datenbank**: MariaDB/MySQL
- **Betrieb**: XAMPP/MAMP (lokal)

## Installation

### Voraussetzungen

- XAMPP oder MAMP installiert
- PHP 7.4 oder höher
- MariaDB/MySQL

### Setup

1. **Projekt klonen/kopieren** in das `htdocs` Verzeichnis (XAMPP) oder `htdocs` (MAMP)

2. **Datenbank erstellen**:
   - Öffnen Sie phpMyAdmin (http://localhost/phpmyadmin)
   - Importieren Sie die Datei `database.sql`
   - Oder führen Sie die SQL-Befehle manuell aus

3. **Konfiguration anpassen** (falls nötig):
   - Öffnen Sie `config.php`
   - Passen Sie die Datenbankverbindung an (Standard: localhost, root, kein Passwort)

4. **Upload-Verzeichnisse** werden automatisch erstellt beim ersten Aufruf

5. **Standard-Admin-Zugang**:
   - Benutzername: `admin`
   - Passwort: `admin123`
   - ⚠️ **WICHTIG**: Ändern Sie das Passwort nach dem ersten Login!

## Verwendung

### Als Gast
- Clips ansehen
- Spiele mit Durchschnittsbewertungen sehen
- Registrieren/Anmelden

### Als User
- Clips hochladen
- Eigene Clips verwalten (bearbeiten, löschen)
- Spiele bewerten
- Clips liken
- Profil mit Avatar bearbeiten

### Als Admin
- Alle User-Funktionen
- Clips/Reviews sperren oder löschen
- Spiele verwalten
- Benutzerrollen ändern
- Statistiken einsehen

## Projektstruktur

```
gaminghub/
├── config.php              # Datenbankkonfiguration und Hilfsfunktionen
├── database.sql            # Datenbankschema
├── index.php               # Home-Seite
├── login.php               # Anmeldung
├── register.php            # Registrierung
├── logout.php              # Abmeldung
├── upload.php              # Clip-Upload
├── video.php               # Clip-Detail-Seite
├── dashboard.php           # Meine Clips
├── edit_video.php          # Clip bearbeiten
├── games.php               # Spiele & Reviews
├── profile.php             # Profil bearbeiten
├── admin.php               # Admin-Panel
├── includes/
│   ├── header.php          # Header mit Navigation
│   └── footer.php          # Footer
└── uploads/
    ├── videos/             # Hochgeladene Videos
    └── avatars/            # Hochgeladene Avatare
```

## Sicherheit

- Passwörter werden mit `password_hash()` gehasht
- Sichere Dateinamen für Uploads (userID_timestamp_random.ext)
- MIME-Type-Validierung für Uploads
- Prepared Statements gegen SQL-Injection
- Session-basierte Authentifizierung
- Zugriffsrechte-Checks auf allen Seiten
- `.htaccess` in Upload-Verzeichnissen verhindert Code-Ausführung

## Datei-Upload

- **Videos**: Max. 50 MB, Formate: MP4, WebM
- **Avatare**: Max. 2 MB, Formate: JPEG, PNG
- Dateien werden in `uploads/videos/` bzw. `uploads/avatars/` gespeichert

## Datenbankstruktur

- `users`: Benutzer (username, email, password_hash, role, avatar_path)
- `games`: Spiele (name, description)
- `videos`: Clips (title, description, video_path, likes_count, is_public, is_blocked)
- `reviews`: Bewertungen (rating 1-5, review_text, is_blocked)
- `likes`: Likes für Videos (user_id, video_id)

## Entwickelt von

- Yunus Emre Demircan
- Rafael Khan

Kurs: BWI-BB-3-WS2025-WEB1-DE/159624

## Lizenz

Dieses Projekt wurde im Rahmen eines Kurses erstellt.

