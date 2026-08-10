<?php

$lang['Metadata Editor'] = 'Metadaten-Editor';
$lang['Edit metadata (Metadata Editor)'] = 'Metadaten bearbeiten (Metadaten-Editor)';
$lang['%d photo(s) updated by Metadata Editor'] = '%d Foto(s) durch den Metadaten-Editor aktualisiert';
$lang['Title, description, author and keywords were written to the files, but Piwigo will not import them into the database until "Use IPTC data during synchronization" is enabled in Metadata Editor settings.'] = 'Titel, Beschreibung, Autor und Schlagwörter wurden in die Dateien geschrieben, aber Piwigo übernimmt sie erst in die Datenbank, wenn "IPTC-Daten bei der Synchronisation verwenden" in den Einstellungen des Metadaten-Editors aktiviert ist.';
$lang['Photo #%d could not be updated: %s'] = 'Foto #%d konnte nicht aktualisiert werden: %s';

$lang['exiftool version %s detected'] = 'exiftool-Version %s erkannt';
$lang['exiftool could not be executed'] = 'exiftool konnte nicht ausgeführt werden';
$lang['File not found or not writable'] = 'Datei nicht gefunden oder nicht beschreibbar';

$lang['Settings saved'] = 'Einstellungen gespeichert';
$lang['IPTC synchronization enabled'] = 'IPTC-Synchronisation aktiviert';

$lang['exiftool'] = 'exiftool';
$lang['Path to the exiftool executable'] = 'Pfad zur exiftool-Anwendung';
$lang['Test'] = 'Testen';
$lang['If exiftool is available in the server PATH, "exiftool" (default) is enough. Otherwise enter the full path, e.g. /usr/bin/exiftool or C:\Tools\exiftool.exe'] = 'Wenn exiftool im PATH des Servers liegt, genügt "exiftool" (Standard). Ansonsten den vollständigen Pfad angeben, z. B. /usr/bin/exiftool oder C:\Tools\exiftool.exe';
$lang['Defaults'] = 'Standardwerte';
$lang['Pre-check "keep a backup copy" in the Batch Manager form by default'] = '"Sicherungskopie behalten" im Batch-Manager-Formular standardmäßig vorauswählen';
$lang['Save Settings'] = 'Einstellungen speichern';
$lang['IPTC synchronization'] = 'IPTC-Synchronisation';
$lang['IPTC synchronization is enabled: title, description, author and keywords written by Metadata Editor will be imported into the Piwigo database.'] = 'Die IPTC-Synchronisation ist aktiviert: Titel, Beschreibung, Autor und Schlagwörter, die der Metadaten-Editor schreibt, werden in die Piwigo-Datenbank übernommen.';
$lang['IPTC synchronization is currently disabled in Piwigo. Metadata Editor will still write title, description, author and keywords to the files, but Piwigo will not import them into the database until this is enabled.'] = 'Die IPTC-Synchronisation ist in Piwigo derzeit deaktiviert. Der Metadaten-Editor schreibt Titel, Beschreibung, Autor und Schlagwörter dennoch in die Dateien, Piwigo übernimmt sie aber erst in die Datenbank, wenn dies aktiviert ist.';
$lang['Enable IPTC synchronization'] = 'IPTC-Synchronisation aktivieren';
$lang['Timestamps are read from EXIF by default and always sync into Piwigo, independently of this setting.'] = 'Zeitstempel werden standardmäßig aus EXIF gelesen und unabhängig von dieser Einstellung immer mit Piwigo synchronisiert.';

$lang['Metadata fields'] = 'Metadaten-Felder';
$lang['Leave a field empty to keep it unchanged for all selected photos.'] = 'Ein Feld leer lassen, um es bei allen ausgewählten Fotos unverändert zu lassen.';
$lang['Title'] = 'Titel';
$lang['Description'] = 'Beschreibung';
$lang['Author'] = 'Autor';
$lang['Keywords'] = 'Schlagwörter';
$lang['comma separated'] = 'kommagetrennt';
$lang['Timestamp'] = 'Zeitstempel';
$lang['Do not change timestamp'] = 'Zeitstempel nicht ändern';
$lang['Set to a fixed date/time'] = 'Auf festes Datum/Uhrzeit setzen';
$lang['Shift relative to the current timestamp'] = 'Relativ zum aktuellen Zeitstempel verschieben';
$lang['The change is applied to the capture dates of the file (DateTimeOriginal, CreateDate, ModifyDate) and then re-synchronized into the Piwigo database.'] = 'Die Änderung wird auf die Aufnahmedaten der Datei angewendet (DateTimeOriginal, CreateDate, ModifyDate) und anschließend mit der Piwigo-Datenbank synchronisiert.';
$lang['Options'] = 'Optionen';
$lang['Keep a backup copy of the original file (*_original)'] = 'Sicherungskopie der Originaldatei behalten (*_original)';

$lang['Minutes'] = 'Minuten';
$lang['Hours'] = 'Stunden';
$lang['Days'] = 'Tage';

$lang['Invalid timestamp mode'] = 'Ungültiger Zeitstempel-Modus';
$lang['Please enter a valid date and time for the fixed timestamp'] = 'Bitte ein gültiges Datum mit Uhrzeit für den festen Zeitstempel angeben';
$lang['Please enter a positive amount for the relative time shift'] = 'Bitte einen positiven Wert für die relative Zeitverschiebung angeben';
$lang['Nothing to do: no field was filled in and the timestamp is unchanged'] = 'Nichts zu tun: Kein Feld wurde ausgefüllt und der Zeitstempel bleibt unverändert';
$lang['... and %d more photo(s)'] = '... und %d weitere Foto(s)';
$lang['Preview only - no file has been modified. Uncheck "Preview only" and submit again to apply the changes to %d photo(s).'] = 'Nur Vorschau - keine Datei wurde verändert. "Nur Vorschau" abwählen und erneut absenden, um die Änderungen auf %d Foto(s) anzuwenden.';
$lang['Fields to be written on every selected photo: %s'] = 'Felder, die bei jedem ausgewählten Foto geschrieben werden: %s';
$lang['no timestamp found'] = 'kein Zeitstempel gefunden';
$lang['unchanged (no base timestamp)'] = 'unverändert (kein Ausgangs-Zeitstempel)';
$lang['Preview only (no file is modified)'] = 'Nur Vorschau (keine Datei wird verändert)';
$lang['Shows the resulting timestamp for every photo before anything is written.'] = 'Zeigt für jedes Foto den resultierenden Zeitstempel an, bevor etwas geschrieben wird.';

?>
