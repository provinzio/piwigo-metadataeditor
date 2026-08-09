<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

check_status(ACCESS_ADMINISTRATOR);

global $template, $conf;

$conf_plugin = metadataeditor_get_conf();
$test_result = null;

if (!empty($_POST))
{
  check_pwg_token();

  if (isset($_POST['me_save_settings']))
  {
    $conf_plugin['exiftool_path'] = trim($_POST['exiftool_path']) !== '' ? trim($_POST['exiftool_path']) : 'exiftool';
    $conf_plugin['backup_default'] = isset($_POST['backup_default']);

    metadataeditor_save_conf($conf_plugin);
    $page['infos'][] = l10n('Settings saved');
  }
  elseif (isset($_POST['me_test_exiftool']))
  {
    // test the path currently in the form, not necessarily the saved one
    $conf_plugin['exiftool_path'] = trim($_POST['exiftool_path']) !== '' ? trim($_POST['exiftool_path']) : 'exiftool';
    $test_result = metadataeditor_test_exiftool();
  }
  elseif (isset($_POST['me_enable_iptc']))
  {
    conf_update_param('use_iptc', true, true);
    $page['infos'][] = l10n('IPTC synchronization enabled');
  }
}

$template->assign(array(
  'ME_exiftool_path'   => $conf_plugin['exiftool_path'],
  'ME_backup_default'  => $conf_plugin['backup_default'],
  'ME_use_iptc'        => !empty($conf['use_iptc']),
  'ME_test_result'     => $test_result,
  'F_ACTION'           => get_root_url().'admin.php?page=plugin-'.METADATAEDITOR_ID,
  'PWG_TOKEN'          => get_pwg_token(),
));

$template->set_filenames(array('plugin_admin_content' => METADATAEDITOR_PATH.'template/admin.tpl'));
$template->assign_var_from_handle('ADMIN_CONTENT', 'plugin_admin_content');
