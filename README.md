# Metadata Editor — Piwigo plugin

Edit EXIF/IPTC/XMP metadata and timestamps of selected photos directly from the
Piwigo **Batch Manager** (caddie or any other selection) — including shifting
all timestamps relative to their current value, e.g. *+1 hour* to fix a camera
clock that was off.

Changes are written **into the original files** with
[ExifTool](https://exiftool.org/) and then re-synchronized into the Piwigo
database, so the files stay the single source of truth.

*Deutsche Beschreibung siehe unten.*

## Features

- **Batch Manager integration** — works with the caddie ("Sammelkorb") and any
  other Batch Manager selection (album, search result, last import, …).
- **Timestamp editing**
  - set all date/time fields to a fixed date and time, or
  - shift them relative to the current value (± minutes / hours / days),
    applied per photo to its own timestamp.
- **Text metadata** — write title, description, author and comma-separated
  keywords to IPTC and XMP in one go.
- **Preview (dry run)** — enabled by default: shows `old → new` for every
  selected photo before anything is written. Uncheck it to apply.
- **Safe by design**
  - optional `*_original` backup copy of every file,
  - exiftool is executed without a shell (no escaping pitfalls),
  - a single exiftool process per batch (fast even for hundreds of photos),
  - per-file error reporting.
- **Database sync** — after writing, Piwigo's own `sync_metadata()` re-imports
  the files, so gallery and files never diverge.

## Requirements

| Component | Version |
|-----------|---------|
| Piwigo    | 12 or newer |
| PHP       | 7.4 or newer (`proc_open` must be allowed) |
| ExifTool  | any recent version, reachable by the web server |

## Installation

1. Download `MetadataEditor.zip` from the
   [latest release](../../releases/latest).
2. In Piwigo go to **Administration → Plugins → Install** and upload the zip
   (or unzip it into your `plugins/` directory).
3. Activate **Metadata Editor**.
4. Open **Administration → Plugins → Metadata Editor** and set the path to the
   exiftool executable (just `exiftool` if it is in the server's `PATH`), then
   press **Test**.

## Usage

1. Put photos into the caddie (or build any Batch Manager selection).
2. Open **Administration → Batch Manager**, choose the selection and pick
   **Edit metadata (Metadata Editor)** as the action.
3. Fill in only what you want to change — empty fields are left untouched.
4. Submit once with **Preview only** checked to review the `old → new`
   timestamps, then uncheck it and submit again to apply.

### Notes

- Timestamp changes are applied to *all* date/time fields of the file
  (EXIF, IPTC, XMP and file dates) via exiftool's `-Time:All`.
- Title/description/author/keywords are imported into the Piwigo database
  during sync only when *Use IPTC data during synchronization* is enabled;
  the plugin's settings page offers a one-click switch for it.
- Derivative images (thumbnails etc.) are not touched — only metadata
  changes, never pixels.

## Development

```text
MetadataEditor/
├── main.inc.php             plugin bootstrap + admin menu
├── maintain.class.php       install / uninstall lifecycle
├── admin.php                settings page (exiftool path, defaults)
├── include/
│   ├── functions.inc.php    exiftool wrapper, preview + apply logic
│   └── batch_global.php     Batch Manager form + submit handling
├── template/                Smarty templates
└── language/                en_UK, de_DE
```

A release zip is built automatically by GitHub Actions when a `v*` tag is
pushed; PHP files are lint-checked on every push.

## License

[GPL-2.0-or-later](LICENSE) — the same license as Piwigo itself.

---

## Deutsch

**Metadata Editor** ist ein Piwigo-Plugin, mit dem sich EXIF/IPTC/XMP-Metadaten
und Zeitstempel ausgewählter Fotos direkt aus der **Stapelverarbeitung**
(Sammelkorb oder beliebige andere Auswahl) bearbeiten lassen — insbesondere
lassen sich alle Zeitstempel relativ verschieben, z. B. *+1 Stunde*, wenn die
Kamera-Uhr falsch ging.

Die Änderungen werden mit [ExifTool](https://exiftool.org/) **in die
Originaldateien** geschrieben und anschließend in die Piwigo-Datenbank
zurücksynchronisiert — die Dateien bleiben die einzige Quelle der Wahrheit.

**Kurzanleitung:**

1. `MetadataEditor.zip` aus dem [aktuellen Release](../../releases/latest)
   herunterladen und unter **Administration → Plugins → Installieren**
   hochladen, dann aktivieren.
2. Unter **Administration → Plugins → Metadata Editor** den Pfad zu exiftool
   eintragen und **Testen** klicken.
3. Fotos in den Sammelkorb legen, in der **Stapelverarbeitung** die Aktion
   **Metadaten bearbeiten (Metadaten-Editor)** wählen.
4. Erst mit aktivierter Option **Nur Vorschau** absenden und das Ergebnis
   (`alt → neu` je Foto) prüfen, dann die Option abwählen und anwenden.

Optional wird von jeder Datei eine Sicherungskopie (`*_original`) behalten.
