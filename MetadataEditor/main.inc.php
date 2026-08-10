<?php
/*
Plugin Name: Metadata Editor
Version: 2.0.0
Description: Edit metadata and timestamps of selected photos directly from the Batch Manager (caddie & other selections), including relative time shifting. Piwigo is the source of truth: changes are saved in the Piwigo database first and then written back into the original files via exiftool.
Plugin URI: https://github.com/provinzio/piwigo-metadataeditor
Author: Carsten Docktor
Author URI: https://github.com/provinzio
Has Settings: true
Min PWG: 12
*/

// +-----------------------------------------------------------------------+
// | This file is part of the MetadataEditor plugin for Piwigo.            |
// | Licensed under the GNU General Public License v2 or later.            |
// | See LICENSE for details.                                              |
// +-----------------------------------------------------------------------+

if (!defined('PHPWG_ROOT_PATH'))
{
  die('Hacking attempt!');
}

define('METADATAEDITOR_ID', basename(dirname(__FILE__)));
define('METADATAEDITOR_PATH', PHPWG_PLUGINS_PATH.METADATAEDITOR_ID.'/');
define('METADATAEDITOR_VERSION', '2.0.0');

load_language('plugin.lang', METADATAEDITOR_PATH);

include_once(METADATAEDITOR_PATH.'include/functions.inc.php');
include_once(METADATAEDITOR_PATH.'include/batch_global.php');

add_event_handler('get_admin_plugin_menu_links', 'metadataeditor_admin_menu');

/**
 * Registers the plugin entry in the "Plugins" admin menu.
 */
function metadataeditor_admin_menu($menu)
{
  array_push(
    $menu,
    array(
      'NAME' => l10n('Metadata Editor'),
      'URL'  => get_admin_plugin_menu_link(dirname(__FILE__)).'/admin.php',
    )
  );

  return $menu;
}
