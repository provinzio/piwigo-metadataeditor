<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

add_event_handler('loc_end_element_set_global', 'metadataeditor_batch_global');
add_event_handler('element_set_global_action', 'metadataeditor_batch_global_submit', EVENT_HANDLER_PRIORITY_NEUTRAL, 2);

/** Maximum number of per-photo lines shown in the result output. */
define('METADATAEDITOR_MAX_REPORT_LINES', 50);

/**
 * Adds the "Edit metadata" entry + form to the Batch Manager (global mode)
 * action dropdown, for whatever selection the user built (caddie, category,
 * search results, last import, ...).
 */
function metadataeditor_batch_global()
{
  global $template, $page;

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
  );

  // After a validation error the submitted values are kept, so the user does
  // not have to fill in the form again.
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

  $result = metadataeditor_apply_to_images($collection, $fields);

  if (!empty($result['updated']))
  {
    $page['infos'][] = l10n('%d photo(s) updated by Metadata Editor', count($result['updated']));
  }

  // File-sync problems: the Piwigo database was updated, but the original
  // file could not be written. Reported as warnings, not hard errors.
  metadataeditor_report_lines(
    $page['warnings'],
    $result['warnings'],
    l10n('Photo #%d: database updated, but the file could not be written: %s')
  );

  if (!empty($result['errors']))
  {
    metadataeditor_report_lines(
      $page['errors'],
      $result['errors'],
      l10n('Photo #%d could not be updated: %s')
    );

    // errors happened: keep the form values so the user can retry
    $page['metadataeditor_form_values'] = $fields;
  }
}

/**
 * Appends per-photo report lines (capped at METADATAEDITOR_MAX_REPORT_LINES)
 * to a page message bucket.
 *
 * @param array               $bucket   $page['errors'] / $page['warnings'] (by reference)
 * @param array<int,string>   $messages image_id => message
 * @param string              $format   l10n format with %d (id) and %s (message)
 */
function metadataeditor_report_lines(&$bucket, $messages, $format)
{
  if (!is_array($bucket))
  {
    $bucket = array();
  }

  $shown = 0;

  foreach ($messages as $image_id => $message)
  {
    if (++$shown > METADATAEDITOR_MAX_REPORT_LINES)
    {
      $bucket[] = l10n('... and %d more photo(s)', count($messages) - METADATAEDITOR_MAX_REPORT_LINES);
      break;
    }

    $bucket[] = sprintf($format, (int) $image_id, htmlspecialchars($message));
  }
}
