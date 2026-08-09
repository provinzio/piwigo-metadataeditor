<?php

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

class MetadataEditor_maintain extends PluginMaintain
{
  private $default_conf = array(
    'exiftool_path'  => 'exiftool',
    'backup_default' => false,
  );

  function install($plugin_version, &$errors = array())
  {
    conf_update_param('MetadataEditor', $this->default_conf, true, 'json_encode');
  }

  function activate($plugin_version, &$errors = array())
  {
    global $conf;

    if (!isset($conf['MetadataEditor']))
    {
      $this->install($plugin_version, $errors);
    }
  }

  function deactivate()
  {
  }

  function uninstall()
  {
    conf_delete_param('MetadataEditor');
  }

  function update($old_version, $new_version, &$errors = array())
  {
    global $conf;

    if (!isset($conf['MetadataEditor']))
    {
      $this->install($new_version, $errors);
    }
  }
}
