<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

add_event_handler('loc_end_element_set_global', 'metadataeditor_batch_global');
add_event_handler('element_set_global_action', 'metadataeditor_batch_global_submit', EVENT_HANDLER_PRIORITY_NEUTRAL, 2);

/** Maximum number of per-photo lines shown in preview / error output. */
define('METADATAEDITOR_MAX_REPORT_LINES', 50);

/**
 * Adds the "Edit metadata" entry + form to the Batch Manager (global mode)
 * action dropdown, for whatever selection the user built (caddie, category,
 * search results, last import, ...).
 */
function metadataeditor_batch_global()
{
  global $template, $page;

  $conf_plugin = metadataeditor_get_conf();

  $template->set_filename('ME_batch_global', METADATAEDITOR_PATH.'template/batch_global.tpl');

  $template->assign('ME_units', array(
    'minutes' => l10n('Minutes'),
    'hours'   => l10n('Hours'),
    'days'    => l10n('Days'),
  ));

  $defaults = array(
    'title'         => '',
    'description'   => '',
    'author'        => '',
    'keywords'      => '',
    'date_mode'     => 'none',
    'date_absolute' => '',
    'date_sign'     => '+',
    'date_amount'   => 1,
    'date_unit'     => 'hours',
    'backup'        => !empty($conf_plugin['backup_default']),
    'preview'       => true,
  );

  // After a preview run or a validation error the submitted values are
  // kept, so the user does not have to fill in the form again.
  $values = isset($page['metadataeditor_form_values'])
    ? array_merge($defaults, $page['metadataeditor_form_values'])
    : $defaults;

  $template->assign('ME_values', $values);

  $template->append('element_set_global_plugins_actions', array(
    'ID'      => 'metadataeditor',
    'NAME'    => l10n('Edit metadata (Metadata Editor)'),
    'CONTENT' => $template->parse('ME_batch_global', true),
  ));
}

/**
 * Sanitizes a free-text field coming from the form.
 *
 * Control characters — above all CR/LF — are stripped: exiftool argfiles
 * are line-based, so a newline embedded in a value would otherwise split
 * it into extra lines and let a value like "-o /webroot/shell.php" inject
 * additional exiftool options (argument injection). Removing line breaks
 * and other control characters closes that vector completely; values with
 * spaces, leading "-", "#" or "=" are harmless once they cannot start
 * their own argfile line.
 *
 * @param string $key POST field name
 * @return string
 */
function metadataeditor_read_text($key)
{
  if (!isset($_POST[$key]) || !is_string($_POST[$key]))
  {
    return '';
  }

  // Drop all C0 control characters (incl. CR, LF, TAB) and DEL.
  $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $_POST[$key]);

  // preg_replace returns null on invalid UTF-8; fall back to a byte-wise strip.
  if ($value === null)
  {
    $value = preg_replace('/[\x00-\x1F\x7F]/', '', $_POST[$key]);
  }

  return trim((string) $value);
}

/**
 * Reads the plugin fields from the submitted Batch Manager form.
 *
 * @return array
 */
function metadataeditor_read_form_fields()
{
  return array(
    'title'         => metadataeditor_read_text('me_title'),
    'description'   => metadataeditor_read_text('me_description'),
    'author'        => metadataeditor_read_text('me_author'),
    'keywords'      => metadataeditor_read_text('me_keywords'),
    'date_mode'     => isset($_POST['me_date_mode']) ? $_POST['me_date_mode'] : 'none',
    'date_absolute' => isset($_POST['me_date_absolute']) ? trim($_POST['me_date_absolute']) : '',
    'date_sign'     => (isset($_POST['me_date_sign']) && $_POST['me_date_sign'] === '-') ? '-' : '+',
    'date_amount'   => isset($_POST['me_date_amount']) ? (int) $_POST['me_date_amount'] : 0,
    'date_unit'     => (isset($_POST['me_date_unit'])
                        && in_array($_POST['me_date_unit'], array('minutes', 'hours', 'days'), true))
                        ? $_POST['me_date_unit'] : 'hours',
    'backup'        => isset($_POST['me_backup']),
    'preview'       => isset($_POST['me_preview']),
  );
}

/**
 * Validates the submitted fields. Returns a list of error messages
 * (empty when everything is fine).
 *
 * @param array $fields
 * @return string[]
 */
function metadataeditor_validate_fields($fields)
{
  $errors = array();

  if (!in_array($fields['date_mode'], array('none', 'absolute', 'relative'), true))
  {
    $errors[] = l10n('Invalid timestamp mode');
  }

  if ($fields['date_mode'] === 'absolute'
      && metadataeditor_parse_absolute_date($fields['date_absolute']) === null)
  {
    $errors[] = l10n('Please enter a valid date and time for the fixed timestamp');
  }

  if ($fields['date_mode'] === 'relative' && $fields['date_amount'] < 1)
  {
    $errors[] = l10n('Please enter a positive amount for the relative time shift');
  }

  $has_text = ($fields['title'] !== '' || $fields['description'] !== ''
    || $fields['author'] !== '' || $fields['keywords'] !== '');

  if (!$has_text && $fields['date_mode'] === 'none')
  {
    $errors[] = l10n('Nothing to do: no field was filled in and the timestamp is unchanged');
  }

  return $errors;
}

/**
 * Handles submission of the "Edit metadata" batch action.
 *
 * @param string $action
 * @param int[]  $collection
 */
function metadataeditor_batch_global_submit($action, $collection)
{
  global $page;

  if ($action !== 'metadataeditor')
  {
    return;
  }

  if (empty($collection))
  {
    return;
  }

  $fields = metadataeditor_read_form_fields();

  $validation_errors = metadataeditor_validate_fields($fields);

  if (!empty($validation_errors))
  {
    foreach ($validation_errors as $message)
    {
      $page['errors'][] = $message;
    }

    $page['metadataeditor_form_values'] = $fields;
    return;
  }

  if ($fields['preview'])
  {
    metadataeditor_report_preview($collection, $fields);
    $page['metadataeditor_form_values'] = $fields;
    return;
  }

  $result = metadataeditor_apply_to_images($collection, $fields);

  if (!empty($result['updated']))
  {
    $page['infos'][] = l10n('%d photo(s) updated by Metadata Editor', count($result['updated']));

    $wrote_text_fields = ($fields['title'] !== '' || $fields['description'] !== ''
      || $fields['author'] !== '' || $fields['keywords'] !== '');

    global $conf;
    if ($wrote_text_fields && empty($conf['use_iptc']))
    {
      $page['warnings'][] = l10n('Title, description, author and keywords were written to the files, but Piwigo will not import them into the database until "Use IPTC data during synchronization" is enabled in Metadata Editor settings.');
    }
  }

  if (!empty($result['errors']))
  {
    $shown = 0;

    foreach ($result['errors'] as $image_id => $message)
    {
      if (++$shown > METADATAEDITOR_MAX_REPORT_LINES)
      {
        $page['errors'][] = l10n('... and %d more photo(s)', count($result['errors']) - METADATAEDITOR_MAX_REPORT_LINES);
        break;
      }

      $page['errors'][] = l10n('Photo #%d could not be updated: %s', $image_id, htmlspecialchars($message));
    }

    // errors happened: keep the form values so the user can retry
    $page['metadataeditor_form_values'] = $fields;
  }
}

/**
 * Runs the dry-run preview and pushes the "old -> new" report into the
 * page messages, without modifying any file.
 *
 * @param int[] $collection
 * @param array $fields
 */
function metadataeditor_report_preview($collection, $fields)
{
  global $page;

  $preview = metadataeditor_preview($collection, $fields);

  $page['infos'][] = l10n('Preview only - no file has been modified. Uncheck "Preview only" and submit again to apply the changes to %d photo(s).', count($preview['rows']));

  $text_fields = array();

  foreach (array('title' => l10n('Title'), 'description' => l10n('Description'),
                 'author' => l10n('Author'), 'keywords' => l10n('Keywords')) as $key => $label)
  {
    if ($fields[$key] !== '')
    {
      $text_fields[] = $label.': "'.htmlspecialchars($fields[$key]).'"';
    }
  }

  if (!empty($text_fields))
  {
    $page['infos'][] = l10n('Fields to be written on every selected photo: %s', implode(', ', $text_fields));
  }

  if ($fields['date_mode'] !== 'none')
  {
    $shown = 0;

    foreach ($preview['rows'] as $row)
    {
      if (++$shown > METADATAEDITOR_MAX_REPORT_LINES)
      {
        $page['infos'][] = l10n('... and %d more photo(s)', count($preview['rows']) - METADATAEDITOR_MAX_REPORT_LINES);
        break;
      }

      $old = ($row['old'] !== null) ? htmlspecialchars($row['old']) : l10n('no timestamp found');
      $new = ($row['new'] !== null) ? htmlspecialchars($row['new']) : l10n('unchanged (no base timestamp)');

      $page['infos'][] = htmlspecialchars($row['file']).': '.$old.' &rarr; '.$new;
    }
  }

  foreach ($preview['errors'] as $image_id => $message)
  {
    $page['warnings'][] = l10n('Photo #%d could not be updated: %s', $image_id, htmlspecialchars($message));
  }
}
