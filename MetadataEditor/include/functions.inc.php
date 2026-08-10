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
    'exiftool_path' => 'exiftool',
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
 * Runs exiftool once with a prepared list of argument lines, passed through
 * an exiftool argfile (-@). This spawns a single process regardless of batch
 * size and avoids OS command-line length limits. The line list may contain
 * "-execute" separators to run several per-file commands in one process
 * (needed when each file gets its own absolute capture date).
 *
 * @param string[] $lines exiftool argument lines (options, file paths, -execute)
 * @return array{success: bool, exit_code: int, stdout: string, stderr: string}
 */
function metadataeditor_run_exiftool_argfile(array $lines)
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
  // it must come before -@ and is a no-op on other platforms.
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
 * so the caller can surface it instead of silently discarding it.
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
 * Parses a Piwigo database DATETIME ("YYYY-MM-DD HH:MM:SS") into a DateTime.
 * Empty values and the MySQL zero date are treated as "no date".
 *
 * @param string|null $value
 * @return DateTime|null
 */
function metadataeditor_parse_db_datetime($value)
{
  $value = trim((string) $value);

  if ($value === '' || strpos($value, '0000-00-00') === 0)
  {
    return null;
  }

  $normalized = (strlen($value) === 16) ? $value.':00' : $value;
  $dt = DateTime::createFromFormat('Y-m-d H:i:s', $normalized);

  return ($dt === false) ? null : $dt;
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
 * Splits the comma-separated keywords field into a clean list.
 *
 * @param string $keywords
 * @return string[]
 */
function metadataeditor_split_keywords($keywords)
{
  $result = array();

  foreach (explode(',', (string) $keywords) as $keyword)
  {
    $keyword = trim($keyword);

    if ($keyword !== '')
    {
      $result[] = $keyword;
    }
  }

  return $result;
}

/**
 * Builds the exiftool arguments that write the text metadata into a file.
 * These are identical for every selected photo, so they are computed once.
 *
 * @param array $fields see metadataeditor_apply_to_images()
 * @return string[]
 */
function metadataeditor_build_text_args($fields)
{
  $args = array();

  if ($fields['title'] !== '')
  {
    $args[] = '-IPTC:ObjectName='.$fields['title'];
    $args[] = '-XMP-dc:Title='.$fields['title'];
  }

  if ($fields['description'] !== '')
  {
    $args[] = '-IPTC:Caption-Abstract='.$fields['description'];
    $args[] = '-XMP-dc:Description='.$fields['description'];
  }

  if ($fields['author'] !== '')
  {
    $args[] = '-IPTC:By-line='.$fields['author'];
    $args[] = '-XMP-dc:Creator='.$fields['author'];
  }

  $keywords = metadataeditor_split_keywords($fields['keywords']);

  if (!empty($keywords))
  {
    // Assign one value at a time (clearing the list first). We deliberately do
    // NOT use exiftool's global "-sep ," option: being global, it would also
    // split a comma inside the author field ("Doe, Jane" -> two creators).
    $args[] = '-IPTC:Keywords=';
    $args[] = '-XMP-dc:Subject=';

    foreach ($keywords as $keyword)
    {
      $args[] = '-IPTC:Keywords='.$keyword;
      $args[] = '-XMP-dc:Subject='.$keyword;
    }
  }

  if (!empty($args))
  {
    // Store IPTC text with non-ASCII characters as UTF-8.
    array_unshift($args, '-IPTC:CodedCharacterSet=UTF8');
  }

  return $args;
}

/**
 * Computes the target capture date for one photo, starting from the value
 * stored in the Piwigo database (the source of truth).
 *
 * @param string|null $db_date_creation Piwigo images.date_creation
 * @param array       $fields
 * @return array{changed: bool, datetime: ?DateTime, error: ?string}
 */
function metadataeditor_compute_target_date($db_date_creation, $fields)
{
  $mode = isset($fields['date_mode']) ? $fields['date_mode'] : 'none';

  if ($mode === 'none')
  {
    return array('changed' => false, 'datetime' => null, 'error' => null);
  }

  if ($mode === 'absolute')
  {
    $dt = metadataeditor_parse_absolute_date($fields['date_absolute']);

    if ($dt === null)
    {
      return array('changed' => false, 'datetime' => null,
        'error' => l10n('Please enter a valid date and time for the fixed timestamp'));
    }

    return array('changed' => true, 'datetime' => $dt, 'error' => null);
  }

  // relative: shift the Piwigo database date (source of truth)
  $base = metadataeditor_parse_db_datetime($db_date_creation);

  if ($base === null)
  {
    return array('changed' => false, 'datetime' => null,
      'error' => l10n('No capture date in the Piwigo database to shift from'));
  }

  $dt = metadataeditor_shift_datetime($base, $fields['date_sign'], $fields['date_amount'], $fields['date_unit']);

  return array('changed' => true, 'datetime' => $dt, 'error' => null);
}

/**
 * Loads id, path, file name, database creation date and the text columns
 * (name, comment, author) for a collection of image ids.
 *
 * @param int[] $collection
 * @return array<int,array{id:int, path:string, file:string, date_creation:?string,
 *                          name:?string, comment:?string, author:?string, filepath:string}>
 */
function metadataeditor_get_image_files($collection)
{
  $images = array();

  if (empty($collection))
  {
    return $images;
  }

  $query = '
SELECT id, path, file, date_creation, name, comment, author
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
 * Updates the scalar text/date columns of one image row in the Piwigo
 * database. Column names are hard-coded (never user input); values are
 * escaped.
 *
 * @param int                  $id
 * @param array<string,string> $set column => value (name|comment|author|date_creation)
 * @return void
 */
function metadataeditor_update_image_row($id, array $set)
{
  if (empty($set))
  {
    return;
  }

  $assignments = array();

  foreach ($set as $column => $value)
  {
    $assignments[] = $column." = '".pwg_db_real_escape_string($value)."'";
  }

  $query = '
UPDATE '.IMAGES_TABLE.'
  SET '.implode(', ', $assignments).'
  WHERE id = '.(int) $id.'
;';
  pwg_query($query);
}

/**
 * Applies the requested metadata / timestamp changes to a collection of
 * image ids.
 *
 * Piwigo is treated as the single source of truth: for every photo the
 * change is first written into the Piwigo database (images table columns
 * name/comment/author/date_creation and, for keywords, the tag system),
 * and only afterwards the resulting values are written back into the
 * original file with exiftool so the file matches the database. Timestamps
 * are written to the file as the absolute computed value (per photo), which
 * keeps file and database in sync even when they differed before.
 *
 * @param int[] $collection image ids
 * @param array $fields     ['title'=>?, 'description'=>?, 'author'=>?, 'keywords'=>?,
 *                            'date_mode'=>'none'|'absolute'|'relative',
 *                            'date_absolute'=>string, 'date_sign'=>'+'|'-',
 *                            'date_amount'=>int, 'date_unit'=>string]
 * @return array{updated: int[], errors: array<int,string>, warnings: array<int,string>}
 */
function metadataeditor_apply_to_images($collection, $fields)
{
  $updated = array();
  $errors = array();
  $warnings = array();

  $images = metadataeditor_get_image_files($collection);

  if (empty($images))
  {
    return array('updated' => $updated, 'errors' => $errors, 'warnings' => $warnings);
  }

  $text_args = metadataeditor_build_text_args($fields);
  $has_text = !empty($text_args);
  $keywords = metadataeditor_split_keywords($fields['keywords']);

  // Piwigo tag helpers live in the admin functions; make sure they are loaded.
  if (!empty($keywords) && !function_exists('set_tags'))
  {
    include_once(PHPWG_ROOT_PATH.'admin/include/functions.php');
  }

  $blocks = array();          // exiftool argfile lines (with -execute separators)
  $file_targets = array();    // image_id => normalized file path (for error mapping)

  foreach ($images as $image)
  {
    $id = $image['id'];

    $target = metadataeditor_compute_target_date($image['date_creation'], $fields);

    if ($target['error'] !== null)
    {
      $errors[$id] = $target['error'];
      continue;
    }

    // --- 1) Piwigo database first (source of truth) ---
    $db_set = array();

    if ($fields['title'] !== '')
    {
      $db_set['name'] = $fields['title'];
    }
    if ($fields['description'] !== '')
    {
      $db_set['comment'] = $fields['description'];
    }
    if ($fields['author'] !== '')
    {
      $db_set['author'] = $fields['author'];
    }
    if ($target['changed'])
    {
      $db_set['date_creation'] = $target['datetime']->format('Y-m-d H:i:s');
    }

    metadataeditor_update_image_row($id, $db_set);

    if (!empty($keywords) && function_exists('set_tags'))
    {
      $tag_ids = array();

      foreach ($keywords as $keyword)
      {
        $tag_ids[] = tag_id_from_tag_name($keyword);
      }

      set_tags($tag_ids, $id);
    }

    $updated[] = $id;

    // --- 2) write the file to match the database (best effort) ---
    if (!$has_text && !$target['changed'])
    {
      continue;
    }

    if (!is_file($image['filepath']) || !is_writable($image['filepath']))
    {
      $warnings[$id] = l10n('File not found or not writable').' ('.$image['path'].')';
      continue;
    }

    $file_targets[$id] = metadataeditor_normalize_path($image['filepath']);

    $blocks[] = '-overwrite_original';

    foreach ($text_args as $arg)
    {
      $blocks[] = $arg;
    }

    if ($target['changed'])
    {
      $blocks[] = '-AllDates='.$target['datetime']->format('Y:m:d H:i:s');
    }

    $blocks[] = $image['filepath'];
    $blocks[] = '-execute';
  }

  if (!empty($blocks))
  {
    $result = metadataeditor_run_exiftool_argfile($blocks);

    if ($result['exit_code'] === -1)
    {
      // exiftool did not start: the database is updated, but no file could be synced
      foreach (array_keys($file_targets) as $id)
      {
        $warnings[$id] = $result['stderr'];
      }
    }
    else
    {
      $parsed = metadataeditor_parse_exiftool_errors($result['stderr'], array_values($file_targets));

      foreach ($file_targets as $id => $norm)
      {
        if (isset($parsed['by_path'][$norm]))
        {
          $warnings[$id] = $parsed['by_path'][$norm];
        }
      }

      if (!empty($parsed['unmatched']))
      {
        foreach (array_keys($file_targets) as $id)
        {
          if (!isset($warnings[$id]))
          {
            $warnings[$id] = implode('; ', $parsed['unmatched']);
          }
        }
      }
    }
  }

  if (!empty($updated))
  {
    invalidate_user_cache();
  }

  return array('updated' => $updated, 'errors' => $errors, 'warnings' => $warnings);
}
