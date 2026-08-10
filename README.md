# Metadata Editor — Piwigo plugin

Edit metadata and timestamps of selected photos directly from the Piwigo
**Batch Manager** (caddie or any other selection) — including shifting the
capture date relative to its current value, e.g. *+1 hour* to fix a camera
clock that was off.

**Piwigo is the source of truth.** Every change is written **into the Piwigo
database first** and then back into the original file with
[ExifTool](https://exiftool.org/), so gallery and file always match — no
Piwigo synchronization option needs to be enabled.

*Deutsche Beschreibung siehe unten.*

## Features

- **Batch Manager integration** — works with the caddie ("Sammelkorb") and any
  other Batch Manager selection (album, search result, last import, …).
- **Timestamp editing**
  - set the capture date to a fixed date and time, or
  - shift it relative to the value stored in Piwigo (± minutes / hours / days),
    computed per photo from its own Piwigo date.
- **Text metadata** — set title, description, author and comma-separated
  keywords. Title/description/author are written to the Piwigo database
  columns, keywords become Piwigo tags, and all of them are mirrored into the
  file's IPTC/XMP.
- **Applied immediately** — the change is saved in Piwigo and written to the
  file in one step. There is no separate confirmation step.
- **Safe by design**
  - exiftool is executed without a shell (no escaping pitfalls) and free-text
    fields are stripped of control characters (no argument injection),
  - a single exiftool process per batch (fast even for hundreds of photos),
  - the capture date is written only to `DateTimeOriginal`, `CreateDate` and
    `ModifyDate` (via `-AllDates`), never to unrelated GPS/XMP date tags,
  - per-file error reporting; the original file is overwritten in place.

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

### Install / update from the command line

Download the latest release, unpack it in the current directory (your Piwigo
`plugins/` folder) and remove the archive again — one line:

```bash
curl -L https://github.com/provinzio/piwigo-metadataeditor/releases/latest/download/MetadataEditor.zip -o MetadataEditor.zip && unzip -o MetadataEditor.zip && rm MetadataEditor.zip
```

The archive contains the `MetadataEditor/` folder at its top level, so running
this inside `plugins/` yields `plugins/MetadataEditor/`.

## Usage

1. Put photos into the caddie (or build any Batch Manager selection).
2. Open **Administration → Batch Manager**, choose the selection and pick
   **Edit metadata (Metadata Editor)** as the action.
3. Fill in only what you want to change — empty fields are left untouched.
4. Submit. The change is saved in Piwigo and written to the files right away.

### Notes

- The **relative time shift starts from the capture date stored in Piwigo**
  (`date_creation`), not from the file. The new value is saved in Piwigo and
  written to the file's `DateTimeOriginal`, `CreateDate` and `ModifyDate`, so
  both stay in sync.
- Because the plugin writes the Piwigo database directly, title, description,
  author and keywords appear in Piwigo immediately — independently of the
  *Use IPTC data during synchronization* core option.
- Derivative images (thumbnails etc.) are not touched — only metadata
  changes, never pixels.

## Development

```text
MetadataEditor/
├── main.inc.php             plugin bootstrap + admin menu
├── maintain.class.php       install / uninstall lifecycle
├── admin.php                settings page (exiftool path)
├── include/
│   ├── functions.inc.php    exiftool wrapper, DB + file apply logic
│   └── batch_global.php     Batch Manager form + submit handling
├── template/                Smarty templates
└── language/                en_UK, de_DE
```

A release zip is built automatically by GitHub Actions when a `v*` tag is
pushed; PHP files are lint-checked (php -l, PHPStan) and the workflows are
linted (actionlint) on every push.

## License

[GPL-2.0-or-later](LICENSE) — the same license as Piwigo itself.

---

## Deutsch

**Metadata Editor** ist ein Piwigo-Plugin, mit dem sich Metadaten und
Zeitstempel ausgewählter Fotos direkt aus der **Stapelverarbeitung**
(Sammelkorb oder beliebige andere Auswahl) bearbeiten lassen — insbesondere
lässt sich das Aufnahmedatum relativ verschieben, z. B. *+1 Stunde*, wenn die
Kamera-Uhr falsch ging.

**Piwigo ist die Quelle der Wahrheit.** Jede Änderung wird **zuerst in die
Piwigo-Datenbank** geschrieben und anschließend mit
[ExifTool](https://exiftool.org/) in die Originaldatei zurückgeschrieben —
Galerie und Datei stimmen dadurch immer überein, ohne dass eine
Synchronisationsoption in Piwigo aktiviert werden muss.

**Kurzanleitung:**

1. `MetadataEditor.zip` aus dem [aktuellen Release](../../releases/latest)
   herunterladen und unter **Administration → Plugins → Installieren**
   hochladen, dann aktivieren.
2. Unter **Administration → Plugins → Metadata Editor** den Pfad zu exiftool
   eintragen und **Testen** klicken.
3. Fotos in den Sammelkorb legen, in der **Stapelverarbeitung** die Aktion
   **Metadaten bearbeiten (Metadaten-Editor)** wählen.
4. Felder ausfüllen und absenden — die Änderung wird sofort in Piwigo
   gespeichert und in die Dateien geschrieben.

Installation bzw. Update per Kommandozeile (im `plugins/`-Ordner ausführen):

```bash
curl -L https://github.com/provinzio/piwigo-metadataeditor/releases/latest/download/MetadataEditor.zip -o MetadataEditor.zip && unzip -o MetadataEditor.zip && rm MetadataEditor.zip
```
