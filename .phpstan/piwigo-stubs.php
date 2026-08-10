<?php
/**
 * Minimal Piwigo core stubs for static analysis (PHPStan).
 * Only the symbols used by the MetadataEditor plugin are declared here;
 * signatures follow the Piwigo core (include/functions*.php, admin/include/*).
 *
 * This file is never loaded by Piwigo itself.
 */

define('PHPWG_ROOT_PATH', './');
define('PHPWG_PLUGINS_PATH', './plugins/');
define('IMAGES_TABLE', 'piwigo_images');
define('ACCESS_ADMINISTRATOR', 3);
define('EVENT_HANDLER_PRIORITY_NEUTRAL', 50);

// defined in main.inc.php / batch_global.php at runtime
define('METADATAEDITOR_ID', 'MetadataEditor');
define('METADATAEDITOR_PATH', './plugins/MetadataEditor/');
define('METADATAEDITOR_VERSION', '1.0.0');

/**
 * @param string $key
 * @param mixed ...$args
 * @return string
 */
function l10n($key, ...$args) { return ''; }

/**
 * @param string $event
 * @param callable $func
 * @param int $priority
 * @param int $accepted_args
 * @return void
 */
function add_event_handler($event, $func, $priority = EVENT_HANDLER_PRIORITY_NEUTRAL, $accepted_args = 1) {}

/**
 * @param string $filename
 * @param string $dirname
 * @param array<string,mixed> $options
 * @return bool
 */
function load_language($filename, $dirname = '', $options = array()) { return true; }

/**
 * @param string $menu_page
 * @return string
 */
function get_admin_plugin_menu_link($menu_page) { return ''; }

/**
 * @param string $param
 * @param mixed $value
 * @param bool $updateGlobal
 * @param callable|null $parser
 * @return void
 */
function conf_update_param($param, $value, $updateGlobal = false, $parser = null) {}

/**
 * @param string|string[] $params
 * @return void
 */
function conf_delete_param($params) {}

/**
 * @param string $query
 * @return mixed
 */
function pwg_query($query) { return null; }

/**
 * @param mixed $result
 * @return array<string,string>|null
 */
function pwg_db_fetch_assoc($result) { return null; }

/**
 * @param int $access_type
 * @return void
 */
function check_status($access_type) {}

/** @return void */
function check_pwg_token() {}

/** @return string */
function get_pwg_token() { return ''; }

/**
 * @param bool $with_scheme
 * @return string
 */
function get_root_url($with_scheme = false) { return ''; }

/**
 * @param string $s
 * @return string
 */
function pwg_db_real_escape_string($s) { return ''; }

/**
 * @param string $tag_name
 * @return int
 */
function tag_id_from_tag_name($tag_name) { return 0; }

/**
 * @param int[] $tags
 * @param int   $image_id
 * @return void
 */
function set_tags($tags, $image_id) {}

/**
 * @param bool $full
 * @return void
 */
function invalidate_user_cache($full = true) {}

class PluginMaintain
{
  /** @var string */
  protected $plugin_id;

  /** @param string $id */
  public function __construct($id = '') { $this->plugin_id = $id; }
}

class Template
{
  /**
   * @param string|array<string,string> $handle
   * @param string|null $filename
   * @return void
   */
  public function set_filename($handle, $filename = null) {}

  /**
   * @param array<string,string> $filenames
   * @return void
   */
  public function set_filenames($filenames) {}

  /**
   * @param string|array<string,mixed> $name
   * @param mixed $value
   * @return void
   */
  public function assign($name, $value = null) {}

  /**
   * @param string $name
   * @param mixed $value
   * @param bool $merge
   * @return void
   */
  public function append($name, $value = null, $merge = false) {}

  /**
   * @param string $handle
   * @param bool $return
   * @return string|void
   */
  public function parse($handle, $return = false) {}

  /**
   * @param string $varname
   * @param string $handle
   * @return void
   */
  public function assign_var_from_handle($varname, $handle) {}
}
