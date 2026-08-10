<?php

$lang['Metadata Editor'] = 'Metadata Editor';
$lang['Edit metadata (Metadata Editor)'] = 'Edit metadata (Metadata Editor)';
$lang['%d photo(s) updated by Metadata Editor'] = '%d photo(s) updated by Metadata Editor';
$lang['Photo #%d could not be updated: %s'] = 'Photo #%d could not be updated: %s';
$lang['Photo #%d: database updated, but the file could not be written: %s'] = 'Photo #%d: database updated, but the file could not be written: %s';
$lang['... and %d more photo(s)'] = '... and %d more photo(s)';

$lang['exiftool version %s detected'] = 'exiftool version %s detected';
$lang['exiftool could not be executed'] = 'exiftool could not be executed';
$lang['File not found or not writable'] = 'File not found or not writable';

$lang['Settings saved'] = 'Settings saved';

$lang['exiftool'] = 'exiftool';
$lang['Path to the exiftool executable'] = 'Path to the exiftool executable';
$lang['Test'] = 'Test';
$lang['If exiftool is available in the server PATH, "exiftool" (default) is enough. Otherwise enter the full path, e.g. /usr/bin/exiftool or C:\Tools\exiftool.exe'] = 'If exiftool is available in the server PATH, "exiftool" (default) is enough. Otherwise enter the full path, e.g. /usr/bin/exiftool or C:\Tools\exiftool.exe';
$lang['Save Settings'] = 'Save Settings';
$lang['Metadata Editor uses the Piwigo database as the source of truth: changes are saved in Piwigo first and then written back into the original files with exiftool. No Piwigo synchronization option needs to be enabled.'] = 'Metadata Editor uses the Piwigo database as the source of truth: changes are saved in Piwigo first and then written back into the original files with exiftool. No Piwigo synchronization option needs to be enabled.';

$lang['Metadata fields'] = 'Metadata fields';
$lang['Leave a field empty to keep it unchanged for all selected photos.'] = 'Leave a field empty to keep it unchanged for all selected photos.';
$lang['Changes are written to the Piwigo database first (the source of truth) and then back into the original files. They are applied immediately.'] = 'Changes are written to the Piwigo database first (the source of truth) and then back into the original files. They are applied immediately.';
$lang['Title'] = 'Title';
$lang['Description'] = 'Description';
$lang['Author'] = 'Author';
$lang['Keywords'] = 'Keywords';
$lang['comma separated'] = 'comma separated';
$lang['Timestamp'] = 'Timestamp';
$lang['Do not change timestamp'] = 'Do not change timestamp';
$lang['Set to a fixed date/time'] = 'Set to a fixed date/time';
$lang['Shift relative to the current timestamp'] = 'Shift relative to the current timestamp';
$lang['The relative shift starts from the capture date stored in Piwigo. The new date is saved in Piwigo and written to the capture dates of the file (DateTimeOriginal, CreateDate, ModifyDate).'] = 'The relative shift starts from the capture date stored in Piwigo. The new date is saved in Piwigo and written to the capture dates of the file (DateTimeOriginal, CreateDate, ModifyDate).';

$lang['Minutes'] = 'Minutes';
$lang['Hours'] = 'Hours';
$lang['Days'] = 'Days';

$lang['Invalid timestamp mode'] = 'Invalid timestamp mode';
$lang['Please enter a valid date and time for the fixed timestamp'] = 'Please enter a valid date and time for the fixed timestamp';
$lang['Please enter a positive amount for the relative time shift'] = 'Please enter a positive amount for the relative time shift';
$lang['Nothing to do: no field was filled in and the timestamp is unchanged'] = 'Nothing to do: no field was filled in and the timestamp is unchanged';
$lang['No capture date in the Piwigo database to shift from'] = 'No capture date in the Piwigo database to shift from';

?>
