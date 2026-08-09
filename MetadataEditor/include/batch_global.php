<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

add_event_handler('loc_end_element_set_global', 'metadataeditor_batch_global');
add_event_handler('element_set_global_action', 'metadataeditor_batch_global_submit', EVENT_HANDLER_PRIORITY_NEUTRAL, 2);

/**
 * Adds the "Edit metadata" entry + form to the Batch Manager (global mode)
 * action dropdown, for whatever selection the user built (caddie, category,
 * search results, last import, ...).
 */
function metadataeditor_batch_global()
{
  global $template;

  $conf_plugin = metadataeditor_get_conf();

  $template->set_filename('ME_batch_global', METADATAEDITOR_PATH.'template/batch_global.tpl');

  $template->assign('ME_units', array(
    'minutes' => l10n('Minutes'),
    'hours'   => l10n('Hours'),
    'days'    => l10n('Days'),
  ));

  $template->assign('ME_backup_default', !empty($conf_plugin['backup_default']));

  $template->append('element_set_global_plugins_actions', array(
    'ID'      => 'metadataeditor',
    'NAME'    => l10n('Edit metadata (Metadata Editor)'),
    'CONTENT' => $template->parse('ME_batch_global', true),
  ));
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

  $fields = array(
    'title'         => isset($_POST['me_title']) ? trim($_POST['me_title']) : '',
    'description'   => isset($_POST['me_description']) ? trim($_POST['me_description']) : '',
    'author'        => isset($_POST['me_author']) ? trim($_POST['me_author']) : '',
    'keywords'      => isset($_POST['me_keywords']) ? trim($_POST['me_keywords']) : '',
    'date_mode'     => isset($_POST['me_date_mode']) ? $_POST['me_date_mode'] : 'none',
    'date_absolute' => isset($_POST['me_date_absolute']) ? $_POST['me_date_absolute'] : '',
    'date_sign'     => (isset($_POST['me_date_sign']) && $_POST['me_date_sign'] === '-') ? '-' : '+',
    'date_amount'   => isset($_POST['me_date_amount']) ? (int) $_POST['me_date_amount'] : 0,
    'date_unit'     => isset($_POST['me_date_unit']) ? $_POST['me_date_unit'] : 'hours',
    'backup'        => isset($_POST['me_backup']),
  );

  $result = metadataeditor_apply_to_images($collection, $fields);

  if (!empty($result['updated']))
  {
    $page['infos'][] = l10n('%d photo(s) updated by Metadata Editor', count($result['updated']));

    $conf_plugin = metadataeditor_get_conf();
    $wrote_text_fields = ($fields['title'] !== '' || $fields['description'] !== '' || $fields['author'] !== '' || $fields['keywords'] !== '');

    global $conf;
    if ($wrote_text_fields && empty($conf['use_iptc']))
    {
      $page['warnings'][] = l10n('Title, description, author and keywords were written to the files, but Piwigo will not import them into the database until "Use IPTC data during synchronization" is enabled in Metadata Editor settings.');
    }
  }

  if (!empty($result['errors']))
  {
    foreach ($result['errors'] as $image_id => $message)
    {
      $page['errors'][] = l10n('Photo #%d could not be updated: %s', $image_id, $message);
    }
  }
}
