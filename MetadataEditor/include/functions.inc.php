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
 * Applies the requested metadata / timestamp changes to a collection of
 * image ids: writes to the original files via exiftool, then re-syncs
 * Piwigo's database from the (now updated) files using the core function
 * sync_metadata(), so there is a single source of truth.
 *
 * @param int[] $collection image ids
 * @param array $fields     ['title'=>?, 'description'=>?, 'author'=>?, 'keywords'=>?,
 *                            'date_mode'=>'none'|'absolute'|'relative',
 *                            'date_absolute'=>'YYYY-MM-DD HH:MM:SS',
 *                            'date_sign'=>'+'|'-', 'date_amount'=>int, 'date_unit'=>string,
 *                            'backup'=>bool]
 * @return array{updated: int[], errors: array<int,string>}
 */
function metadataeditor_apply_to_images($collection, $fields)
{
  global $conf;

  $updated = array();
  $errors = array();

  if (empty($collection))
  {
    return array('updated' => $updated, 'errors' => $errors);
  }

  $query = '
SELECT id, path
  FROM '.IMAGES_TABLE.'
  WHERE id IN ('.implode(',', array_map('intval', $collection)).')
;';
  $result = pwg_query($query);

  $base_args = array('-overwrite_original');

  if (!empty($fields['backup']))
  {
    $base_args = array(); // exiftool default behaviour: keep a "*_original" backup copy
  }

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
    // exiftool accepts a repeated -Keywords for multi-value IPTC/XMP keyword lists
    $text_args[] = '-sep';
    $text_args[] = ',';
    $text_args[] = '-IPTC:Keywords='.$fields['keywords'];
    $text_args[] = '-XMP-dc:Subject='.$fields['keywords'];
  }

  $date_args = array();

  if (isset($fields['date_mode']) && $fields['date_mode'] === 'absolute' && !empty($fields['date_absolute']))
  {
    $date_args[] = '-Time:All='.$fields['date_absolute'];
  }
  elseif (isset($fields['date_mode']) && $fields['date_mode'] === 'relative' && !empty($fields['date_amount']))
  {
    $offset = metadataeditor_build_offset($fields['date_amount'], $fields['date_unit']);
    $operator = ($fields['date_sign'] === '-') ? '-=' : '+=';
    $date_args[] = '-Time:All'.$operator.$offset;
  }

  if (empty($text_args) && empty($date_args))
  {
    return array('updated' => $updated, 'errors' => $errors);
  }

  while ($row = pwg_db_fetch_assoc($result))
  {
    $filepath = PHPWG_ROOT_PATH.$row['path'];

    if (!is_file($filepath) || !is_writable($filepath))
    {
      $errors[$row['id']] = l10n('File not found or not writable').' ('.$row['path'].')';
      continue;
    }

    $args = array_merge($base_args, $text_args, $date_args, array($filepath));
    $exif_result = metadataeditor_run_exiftool($args);

    if (!$exif_result['success'])
    {
      $detail = $exif_result['stderr'] !== '' ? $exif_result['stderr'] : $exif_result['stdout'];
      $errors[$row['id']] = $detail;
      continue;
    }

    $updated[] = (int) $row['id'];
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
