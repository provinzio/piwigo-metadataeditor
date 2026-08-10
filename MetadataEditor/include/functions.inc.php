<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

/**
 * Returns the plugin configuration, merged with defaults.
 * Config is stored as JSON in the config table (param "MetadataEditor").
 *
 * @return array
 */
function metadataeditor_get_conf()
{
  global $conf;

  $defaults = array(
    'exiftool_path'  => 'exiftool',
    'backup_default' => false,
  );

  if (isset($conf['MetadataEditor']))
  {
    $stored = $conf['MetadataEditor'];

    if (!is_array($stored))
    {
      $stored = json_decode($stored, true);
    }

    if (is_array($stored))
    {
      return array_merge($defaults, $stored);
    }
  }

  return $defaults;
}

/**
 * Persists the plugin configuration.
 *
 * @param array $new_conf
 */
function metadataeditor_save_conf($new_conf)
{
  conf_update_param('MetadataEditor', $new_conf, true, 'json_encode');
}

/**
 * Runs exiftool with the given arguments, without invoking a shell
 * (array form of proc_open, PHP >= 7.4). Returns success flag, exit
 * code, stdout and stderr.
 *
 * @param string[] $args
 * @return array{success: bool, exit_code: int, stdout: string, stderr: string}
 */
function metadataeditor_run_exiftool(array $args)
{
  $conf_plugin = metadataeditor_get_conf();
  $bin = trim($conf_plugin['exiftool_path']);

  if ($bin === '')
  {
    $bin = 'exiftool';
  }

  $command = array_merge(array($bin), $args);

  $descriptor_spec = array(
    0 => array('pipe', 'r'),
    1 => array('pipe', 'w'),
    2 => array('pipe', 'w'),
  );

  // Array form (PHP >= 7.4): no shell is invoked, arguments need no manual escaping.
  $process = @proc_open($command, $descriptor_spec, $pipes);

  if (!is_resource($process))
  {
    return array(
      'success'   => false,
      'exit_code' => -1,
      'stdout'    => '',
      'stderr'    => 'exiftool could not be started ("'.$bin.'"). Check the path in the plugin settings.',
    );
  }

  fclose($pipes[0]);

  $stdout = stream_get_contents($pipes[1]);
  fclose($pipes[1]);

  $stderr = stream_get_contents($pipes[2]);
  fclose($pipes[2]);

  $exit_code = proc_close($process);

  return array(
    'success'   => ($exit_code === 0),
    'exit_code' => $exit_code,
    'stdout'    => trim($stdout),
    'stderr'    => trim($stderr),
  );
}

/**
 * Runs exiftool once for a whole batch of files, passing all options and
 * file paths through an exiftool argfile (-@). This avoids OS command line
 * length limits and spawns a single process regardless of batch size.
 *
 * @param string[] $args  exiftool options (order is preserved)
 * @param string[] $files absolute file paths, appended after the options
 * @return array{success: bool, exit_code: int, stdout: string, stderr: string}
 */
function metadataeditor_run_exiftool_batch(array $args, array $files)
{
  $argfile = tempnam(sys_get_temp_dir(), 'me_args_');

  if ($argfile === false)
  {
    return array(
      'success'   => false,
      'exit_code' => -1,
      'stdout'    => '',
      'stderr'    => 'Could not create a temporary argument file for exiftool.',
    );
  }

  // One argument per line; exiftool argfiles need no quoting or escaping.
  $lines = array_merge($args, $files);
  $written = file_put_contents($argfile, implode("\n", $lines)."\n");

  if ($written === false)
  {
    @unlink($argfile);
    return array(
      'success'   => false,
      'exit_code' => -1,
      'stdout'    => '',
      'stderr'    => 'Could not write the temporary argument file for exiftool.',
    );
  }

  // filename=UTF8 makes exiftool interpret paths as UTF-8 on Windows;
  // it is a no-op on other platforms.
  $result = metadataeditor_run_exiftool(array('-charset', 'filename=UTF8', '-@', $argfile));

  @unlink($argfile);

  return $result;
}

/**
 * Extracts per-file error messages from exiftool's stderr output.
 * exiftool reports one line per failed file: "Error: <message> - <path>".
 *
 * Error lines are attributed to a known input file only when their path
 * matches one of $known_paths (already normalized). Any "Error:" line that
 * cannot be tied to an input file is returned separately as "unmatched"
 * so the caller can surface it as a batch-level failure instead of
 * silently discarding it (fail-safe: never report a truncated write as a
 * success).
 *
 * @param string   $stderr
 * @param string[] $known_paths normalized paths of the files being written
 * @return array{by_path: array<string,string>, unmatched: string[]}
 */
function metadataeditor_parse_exiftool_errors($stderr, array $known_paths = array())
{
  $by_path = array();
  $unmatched = array();
  $known = array_flip($known_paths);

  foreach (preg_split('/\r?\n/', (string) $stderr) as $line)
  {
    $line = trim($line);

    if (!preg_match('/^Error:\s*(.+?)\s+-\s+(.+)$/', $line, $m))
    {
      continue;
    }

    $path = metadataeditor_normalize_path($m[2]);

    if (empty($known) || isset($known[$path]))
    {
      $by_path[$path] = $m[1];
    }
    else
    {
      $unmatched[] = $line;
    }
  }

  return array('by_path' => $by_path, 'unmatched' => $unmatched);
}

/**
 * Normalizes a file path for comparison with exiftool output
 * (exiftool always reports forward slashes, even on Windows).
 *
 * @param string $path
 * @return string
 */
function metadataeditor_normalize_path($path)
{
  return str_replace('\\', '/', $path);
}

/**
 * Parses the absolute date/time entered by the user. Accepts the
 * datetime-local formats of the form as well as common manual notations.
 *
 * @param string $input
 * @return DateTime|null null when the input cannot be parsed
 */
function metadataeditor_parse_absolute_date($input)
{
  $input = trim((string) $input);

  if ($input === '')
  {
    return null;
  }

  $formats = array(
    'Y-m-d\TH:i:s', // datetime-local with seconds
    'Y-m-d\TH:i',   // datetime-local without seconds
    'Y-m-d H:i:s',
    'Y-m-d H:i',
    'Y:m:d H:i:s',  // exiftool notation
    'Y:m:d H:i',
  );

  foreach ($formats as $format)
  {
    $dt = DateTime::createFromFormat($format, $input);

    if ($dt !== false)
    {
      $parse_state = DateTime::getLastErrors();

      // PHP >= 8.2 returns false when there are no errors at all.
      if ($parse_state === false
          || (empty($parse_state['warning_count']) && empty($parse_state['error_count'])))
      {
        return $dt;
      }
    }
  }

  return null;
}

/**
 * Returns a copy of $dt shifted by the requested amount.
 *
 * @param DateTime $dt
 * @param string   $sign   '+' or '-'
 * @param int      $amount positive amount
 * @param string   $unit   "minutes"|"hours"|"days"
 * @return DateTime
 */
function metadataeditor_shift_datetime($dt, $sign, $amount, $unit)
{
  if (!in_array($unit, array('minutes', 'hours', 'days'), true))
  {
    $unit = 'hours';
  }

  $shifted = clone $dt;
  $shifted->modify(($sign === '-' ? '-' : '+').((int) $amount).' '.$unit);

  return $shifted;
}

/**
 * Checks whether exiftool is reachable and returns its version string
 * (or an error message).
 *
 * @return array{success: bool, message: string}
 */
function metadataeditor_test_exiftool()
{
  $result = metadataeditor_run_exiftool(array('-ver'));

  if ($result['success'] && $result['stdout'] !== '')
  {
    return array(
      'success' => true,
      'message' => l10n('exiftool version %s detected', $result['stdout']),
    );
  }

  $detail = $result['stderr'] !== '' ? $result['stderr'] : $result['stdout'];

  return array(
    'success' => false,
    'message' => l10n('exiftool could not be executed').($detail !== '' ? ' ('.$detail.')' : ''),
  );
}

/**
 * Builds the "Y:M:D h:m:s" offset string exiftool expects after
 * -Time:All+= / -Time:All-= for a relative time shift.
 *
 * @param int    $amount amount to shift, always positive here (sign is handled by caller)
 * @param string $unit   "minutes"|"hours"|"days"
 * @return string
 */
function metadataeditor_build_offset($amount, $unit)
{
  $amount = (int) $amount;
  $days = $hours = $minutes = 0;

  switch ($unit)
  {
    case 'days':
      $days = $amount;
      break;
    case 'hours':
      $hours = $amount;
      break;
    case 'minutes':
    default:
      $minutes = $amount;
      break;
  }

  return sprintf('0:0:%d %d:%d:0', $days, $hours, $minutes);
}

/**
 * Builds the exiftool write arguments for the requested field changes.
 *
 * @param array $fields see metadataeditor_apply_to_images()
 * @return array{args: string[], has_text: bool, has_date: bool}
 */
function metadataeditor_build_write_args($fields)
{
  $text_args = array();

  if (isset($fields['title']) && $fields['title'] !== '')
  {
    $text_args[] = '-IPTC:ObjectName='.$fields['title'];
    $text_args[] = '-XMP-dc:Title='.$fields['title'];
  }

  if (isset($fields['description']) && $fields['description'] !== '')
  {
    $text_args[] = '-IPTC:Caption-Abstract='.$fields['description'];
    $text_args[] = '-XMP-dc:Description='.$fields['description'];
  }

  if (isset($fields['author']) && $fields['author'] !== '')
  {
    $text_args[] = '-IPTC:By-line='.$fields['author'];
    $text_args[] = '-XMP-dc:Creator='.$fields['author'];
  }

  if (isset($fields['keywords']) && $fields['keywords'] !== '')
  {
    // Split into individual keywords in PHP and assign one value at a time
    // (clearing the list first). We deliberately do NOT use exiftool's global
    // "-sep ," option: being global, it would also split a comma inside the
    // author field ("Doe, Jane" -> two creators).
    $keywords = array();

    foreach (explode(',', $fields['keywords']) as $keyword)
    {
      $keyword = trim($keyword);

      if ($keyword !== '')
      {
        $keywords[] = $keyword;
      }
    }

    if (!empty($keywords))
    {
      $text_args[] = '-IPTC:Keywords=';   // clear the existing list first
      $text_args[] = '-XMP-dc:Subject=';

      foreach ($keywords as $keyword)
      {
        $text_args[] = '-IPTC:Keywords='.$keyword;
        $text_args[] = '-XMP-dc:Subject='.$keyword;
      }
    }
  }

  if (!empty($text_args))
  {
    // Make sure IPTC text with non-ASCII characters is stored as UTF-8.
    array_unshift($text_args, '-IPTC:CodedCharacterSet=UTF8');
  }

  $date_args = array();

  // We write the three standard capture dates (DateTimeOriginal, CreateDate,
  // ModifyDate) via the "AllDates" shortcut. Using "Time:All" instead would,
  // for an absolute assignment, create dozens of unrelated GPS/IPTC/XMP date
  // tags (with fabricated timezones); AllDates keeps the change scoped to the
  // capture date that Piwigo actually reads.
  if (isset($fields['date_mode']) && $fields['date_mode'] === 'absolute' && !empty($fields['date_absolute']))
  {
    $dt = metadataeditor_parse_absolute_date($fields['date_absolute']);

    if ($dt !== null)
    {
      $date_args[] = '-AllDates='.$dt->format('Y:m:d H:i:s');
    }
  }
  elseif (isset($fields['date_mode']) && $fields['date_mode'] === 'relative' && !empty($fields['date_amount']))
  {
    $offset = metadataeditor_build_offset($fields['date_amount'], $fields['date_unit']);
    $operator = ($fields['date_sign'] === '-') ? '-=' : '+=';
    $date_args[] = '-AllDates'.$operator.$offset;
  }

  return array(
    'args'     => array_merge($text_args, $date_args),
    'has_text' => !empty($text_args),
    'has_date' => !empty($date_args),
  );
}

/**
 * Loads id, path, file name and database creation date for a collection
 * of image ids.
 *
 * @param int[] $collection
 * @return array<int,array{id:int, path:string, file:string, date_creation:?string, filepath:string}>
 */
function metadataeditor_get_image_files($collection)
{
  $images = array();

  if (empty($collection))
  {
    return $images;
  }

  $query = '
SELECT id, path, file, date_creation
  FROM '.IMAGES_TABLE.'
  WHERE id IN ('.implode(',', array_map('intval', $collection)).')
;';
  $result = pwg_query($query);

  while ($row = pwg_db_fetch_assoc($result))
  {
    $row['id'] = (int) $row['id'];
    $row['filepath'] = PHPWG_ROOT_PATH.$row['path'];
    $images[$row['id']] = $row;
  }

  return $images;
}

/**
 * Reads the best available timestamp (DateTimeOriginal, falling back to
 * CreateDate, then ModifyDate) from a list of files in a single exiftool
 * call.
 *
 * @param string[] $filepaths
 * @return array<string,?string> map of normalized path => "YYYY-MM-DD HH:MM:SS" or null
 */
function metadataeditor_read_file_timestamps(array $filepaths)
{
  $timestamps = array();

  if (empty($filepaths))
  {
    return $timestamps;
  }

  foreach ($filepaths as $filepath)
  {
    $timestamps[metadataeditor_normalize_path($filepath)] = null;
  }

  $result = metadataeditor_run_exiftool_batch(
    array('-j', '-fast', '-DateTimeOriginal', '-CreateDate', '-ModifyDate', '-d', '%Y-%m-%d %H:%M:%S'),
    $filepaths
  );

  if ($result['stdout'] === '')
  {
    return $timestamps;
  }

  $decoded = json_decode($result['stdout'], true);

  if (!is_array($decoded))
  {
    return $timestamps;
  }

  foreach ($decoded as $entry)
  {
    if (!isset($entry['SourceFile']))
    {
      continue;
    }

    $key = metadataeditor_normalize_path($entry['SourceFile']);
    $value = null;

    foreach (array('DateTimeOriginal', 'CreateDate', 'ModifyDate') as $tag)
    {
      if (!empty($entry[$tag]))
      {
        $value = substr($entry[$tag], 0, 19);
        break;
      }
    }

    $timestamps[$key] = $value;
  }

  return $timestamps;
}

/**
 * Computes what would change without writing anything: for every image of
 * the collection, the current timestamp (file first, database as fallback)
 * and the timestamp after the requested change.
 *
 * @param int[] $collection image ids
 * @param array $fields     see metadataeditor_apply_to_images()
 * @return array{rows: array<int,array{id:int, file:string, old:?string, new:?string}>, errors: array<int,string>}
 */
function metadataeditor_preview($collection, $fields)
{
  $rows = array();
  $errors = array();

  $images = metadataeditor_get_image_files($collection);
  $date_mode = isset($fields['date_mode']) ? $fields['date_mode'] : 'none';

  $file_timestamps = array();

  if ($date_mode !== 'none')
  {
    $existing = array();

    foreach ($images as $image)
    {
      if (is_file($image['filepath']))
      {
        $existing[] = $image['filepath'];
      }
    }

    $file_timestamps = metadataeditor_read_file_timestamps($existing);
  }

  $absolute = null;

  if ($date_mode === 'absolute')
  {
    $absolute = metadataeditor_parse_absolute_date($fields['date_absolute']);
  }

  foreach ($images as $image)
  {
    if (!is_file($image['filepath']))
    {
      $errors[$image['id']] = l10n('File not found or not writable').' ('.$image['path'].')';
      continue;
    }

    $key = metadataeditor_normalize_path($image['filepath']);
    $old = isset($file_timestamps[$key]) ? $file_timestamps[$key] : null;

    // Fall back to the database creation date when the file itself has no timestamp.
    if ($old === null && !empty($image['date_creation']))
    {
      $old = $image['date_creation'];
    }

    $new = null;

    if ($date_mode === 'absolute' && $absolute !== null)
    {
      $new = $absolute->format('Y-m-d H:i:s');
    }
    elseif ($date_mode === 'relative' && $old !== null)
    {
      $old_dt = DateTime::createFromFormat('Y-m-d H:i:s', strlen($old) === 16 ? $old.':00' : $old);

      if ($old_dt !== false)
      {
        $new = metadataeditor_shift_datetime(
          $old_dt,
          $fields['date_sign'],
          $fields['date_amount'],
          $fields['date_unit']
        )->format('Y-m-d H:i:s');
      }
    }

    $rows[] = array(
      'id'   => $image['id'],
      'file' => $image['file'],
      'old'  => $old,
      'new'  => $new,
    );
  }

  return array('rows' => $rows, 'errors' => $errors);
}

/**
 * Applies the requested metadata / timestamp changes to a collection of
 * image ids: writes to the original files via a single exiftool batch
 * call, then re-syncs Piwigo's database from the (now updated) files
 * using the core function sync_metadata(), so there is a single source
 * of truth.
 *
 * @param int[] $collection image ids
 * @param array $fields     ['title'=>?, 'description'=>?, 'author'=>?, 'keywords'=>?,
 *                            'date_mode'=>'none'|'absolute'|'relative',
 *                            'date_absolute'=>string, 'date_sign'=>'+'|'-',
 *                            'date_amount'=>int, 'date_unit'=>string,
 *                            'backup'=>bool]
 * @return array{updated: int[], errors: array<int,string>}
 */
function metadataeditor_apply_to_images($collection, $fields)
{
  $updated = array();
  $errors = array();

  $write = metadataeditor_build_write_args($fields);

  if (empty($write['args']))
  {
    return array('updated' => $updated, 'errors' => $errors);
  }

  $images = metadataeditor_get_image_files($collection);
  $writable = array();

  foreach ($images as $image)
  {
    if (!is_file($image['filepath']) || !is_writable($image['filepath']))
    {
      $errors[$image['id']] = l10n('File not found or not writable').' ('.$image['path'].')';
      continue;
    }

    $writable[$image['id']] = $image['filepath'];
  }

  if (empty($writable))
  {
    return array('updated' => $updated, 'errors' => $errors);
  }

  $base_args = empty($fields['backup'])
    ? array('-overwrite_original')
    : array(); // exiftool default behaviour: keep a "*_original" backup copy

  $result = metadataeditor_run_exiftool_batch(
    array_merge($base_args, $write['args']),
    array_values($writable)
  );

  if ($result['exit_code'] === -1)
  {
    // exiftool did not start at all: report the same error for every file
    foreach (array_keys($writable) as $image_id)
    {
      $errors[$image_id] = $result['stderr'];
    }

    return array('updated' => $updated, 'errors' => $errors);
  }

  $normalized = array();

  foreach ($writable as $image_id => $filepath)
  {
    $normalized[$image_id] = metadataeditor_normalize_path($filepath);
  }

  $parsed = metadataeditor_parse_exiftool_errors($result['stderr'], array_values($normalized));
  $file_errors = $parsed['by_path'];

  foreach ($normalized as $image_id => $key)
  {
    if (isset($file_errors[$key]))
    {
      $errors[$image_id] = $file_errors[$key];
    }
    else
    {
      $updated[] = $image_id;
    }
  }

  // exiftool reported an error we cannot attribute to a specific input file.
  // We must not claim the remaining files succeeded, since the failure may
  // have truncated their write: fail the whole batch and surface the detail.
  if (!empty($parsed['unmatched']))
  {
    $updated = array();

    foreach (array_keys($writable) as $image_id)
    {
      if (!isset($errors[$image_id]))
      {
        $errors[$image_id] = implode('; ', $parsed['unmatched']);
      }
    }
  }

  // exiftool failed but reported nothing per file: surface the global error
  if (!$result['success'] && empty($file_errors) && empty($parsed['unmatched']))
  {
    $detail = $result['stderr'] !== '' ? $result['stderr'] : $result['stdout'];

    foreach ($updated as $image_id)
    {
      $errors[$image_id] = $detail;
    }

    $updated = array();
  }

  if (!empty($updated))
  {
    if (!function_exists('sync_metadata'))
    {
      include_once(PHPWG_ROOT_PATH.'admin/include/functions_metadata.php');
    }

    sync_metadata($updated);
    invalidate_user_cache();
  }

  return array('updated' => $updated, 'errors' => $errors);
}
