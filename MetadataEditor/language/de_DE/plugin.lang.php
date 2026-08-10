<?php

$lang['Metadata Editor'] = 'Metadaten-Editor';
$lang['Edit metadata (Metadata Editor)'] = 'Metadaten bearbeiten (Metadaten-Editor)';
$lang['%d photo(s) updated by Metadata Editor'] = '%d Foto(s) durch den Metadaten-Editor aktualisiert';
$lang['Photo #%d could not be updated: %s'] = 'Foto #%d konnte nicht aktualisiert werden: %s';
$lang['Photo #%d: database updated, but the file could not be written: %s'] = 'Foto #%d: Datenbank aktualisiert, aber die Datei konnte nicht geschrieben werden: %s';
$lang['... and %d more photo(s)'] = '... und %d weitere Foto(s)';

$lang['exiftool version %s detected'] = 'exiftool-Version %s erkannt';
$lang['exiftool could not be executed'] = 'exiftool konnte nicht ausgeführt werden';
$lang['File not found or not writable'] = 'Datei nicht gefunden oder nicht beschreibbar';

$lang['Settings saved'] = 'Einstellungen gespeichert';

$lang['exiftool'] = 'exiftool';
$lang['Path to the exiftool executable'] = 'Pfad zur exiftool-Anwendung';
$lang['Test'] = 'Testen';
$lang['If exiftool is available in the server PATH, "exiftool" (default) is enough. Otherwise enter the full path, e.g. /usr/bin/exiftool or C:\Tools\exiftool.exe'] = 'Wenn exiftool im PATH des Servers liegt, genügt "exiftool" (Standard). Ansonsten den vollständigen Pfad angeben, z. B. /usr/bin/exiftool oder C:\Tools\exiftool.exe';
$lang['Save Settings'] = 'Einstellungen speichern';
$lang['Metadata Editor uses the Piwigo database as the source of truth: changes are saved in Piwigo first and then written back into the original files with exiftool. No Piwigo synchronization option needs to be enabled.'] = 'Der Metadaten-Editor verwendet die Piwigo-Datenbank als Quelle der Wahrheit: Änderungen werden zuerst in Piwigo gespeichert und anschließend mit exiftool in die Originaldateien zurückgeschrieben. Es muss keine Piwigo-Synchronisationsoption aktiviert werden.';

$lang['Metadata fields'] = 'Metadaten-Felder';
$lang['Leave a field empty to keep it unchanged for all selected photos.'] = 'Ein Feld leer lassen, um es bei allen ausgewählten Fotos unverändert zu lassen.';
$lang['Changes are written to the Piwigo database first (the source of truth) and then back into the original files. They are applied immediately.'] = 'Änderungen werden zuerst in die Piwigo-Datenbank geschrieben (die Quelle der Wahrheit) und danach in die Originaldateien zurückgeschrieben. Sie werden sofort angewendet.';
$lang['Title'] = 'Titel';
$lang['Description'] = 'Beschreibung';
$lang['Author'] = 'Autor';
$lang['Keywords'] = 'Schlagwörter';
$lang['comma separated'] = 'kommagetrennt';
$lang['Timestamp'] = 'Zeitstempel';
$lang['Do not change timestamp'] = 'Zeitstempel nicht ändern';
$lang['Set to a fixed date/time'] = 'Auf festes Datum/Uhrzeit setzen';
$lang['Shift relative to the current timestamp'] = 'Relativ zum aktuellen Zeitstempel verschieben';
$lang['The relative shift starts from the capture date stored in Piwigo. The new date is saved in Piwigo and written to the capture dates of the file (DateTimeOriginal, CreateDate, ModifyDate).'] = 'Die relative Verschiebung geht vom in Piwigo gespeicherten Aufnahmedatum aus. Das neue Datum wird in Piwigo gespeichert und in die Aufnahmedaten der Datei geschrieben (DateTimeOriginal, CreateDate, ModifyDate).';

$lang['Minutes'] = 'Minuten';
$lang['Hours'] = 'Stunden';
$lang['Days'] = 'Tage';

$lang['Invalid timestamp mode'] = 'Ungültiger Zeitstempel-Modus';
$lang['Please enter a valid date and time for the fixed timestamp'] = 'Bitte ein gültiges Datum mit Uhrzeit für den festen Zeitstempel angeben';
$lang['Please enter a positive amount for the relative time shift'] = 'Bitte einen positiven Wert für die relative Zeitverschiebung angeben';
$lang['Nothing to do: no field was filled in and the timestamp is unchanged'] = 'Nichts zu tun: Kein Feld wurde ausgefüllt und der Zeitstempel bleibt unverändert';
$lang['No capture date in the Piwigo database to shift from'] = 'Kein Aufnahmedatum in der Piwigo-Datenbank vorhanden, von dem aus verschoben werden kann';

?>
