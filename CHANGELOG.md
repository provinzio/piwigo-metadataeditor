# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/provinzio/piwigo-metadataeditor/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/provinzio/piwigo-metadataeditor/releases/tag/v1.0.0
