# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.0.0] - 2026-08-10

Reworked so that **Piwigo is the single source of truth**. Every change is now
written to the Piwigo database first and only then mirrored back into the
original file, which also fixes cases where a relative timestamp shift did not
appear in Piwigo.

### Changed

- **Direction reversed:** the plugin now updates the Piwigo database directly
  (images columns `name`, `comment`, `author`, `date_creation`, and Piwigo
  tags for keywords) and afterwards writes the resulting values back into the
  file. It no longer relies on Piwigo's `sync_metadata()` reading the file.
- **Relative time shift** now starts from the capture date stored in Piwigo
  (`date_creation`) instead of the file, and the computed absolute date is
  written per photo to the file's `DateTimeOriginal`/`CreateDate`/`ModifyDate`,
  so file and database stay consistent.
- Title, description, author and keywords now appear in Piwigo immediately,
  independently of the *Use IPTC data during synchronization* core option.

### Removed

- **Preview (dry run)** mode — changes are applied immediately.
- **Keep a backup copy (`*_original`)** option — the original file is always
  overwritten in place.
- The IPTC-synchronization section and switch on the settings page (no longer
  needed, since the database is written directly).

### Fixed

- A relative timestamp shift (e.g. +5h) not being reflected in the Piwigo
  capture date.

## [1.0.0] - 2026-08-09

### Added

- Batch Manager action "Edit metadata" for any selection (caddie, album,
  search result, last import, …).
- Timestamp editing: set a fixed date/time or shift relative to the current
  value (± minutes / hours / days), applied to the capture dates
  (DateTimeOriginal, CreateDate, ModifyDate) via exiftool `-AllDates`.
- Text metadata: title, description, author and comma-separated keywords,
  written to IPTC and XMP (UTF-8).
- Preview (dry run) mode, enabled by default: shows `old → new` per photo
  before anything is written.
- Optional `*_original` backup copy per file.
- Single batched exiftool process per action (argfile based), with per-file
  error reporting.
- Automatic re-sync of the Piwigo database via `sync_metadata()` after
  writing.
- Settings page: exiftool path with connection test, backup default,
  one-click IPTC synchronization switch.
- Languages: English (en_UK), German (de_DE).

[Unreleased]: https://github.com/provinzio/piwigo-metadataeditor/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/provinzio/piwigo-metadataeditor/releases/tag/v2.0.0
[1.0.0]: https://github.com/provinzio/piwigo-metadataeditor/releases/tag/v1.0.0
