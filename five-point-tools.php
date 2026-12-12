<?php
/**
 * Plugin Name: Five Point Tools
 * Description: Site tools from Five Point Web Solutions: Site Info (business details, shortcodes and blocks), Cache Exclusions (GridPane page cache rules) and Icons (this site's own icons in the Icon block). Manage under Five Point Tools in the admin menu.
 * Version:     1.3.1
 * Author:      Five Point Web Solutions
 * Author URI:  https://fivepointweb.com
 */

defined( 'ABSPATH' ) || exit;

define( 'FPT_VERSION', '1.3.1' );
define( 'FPT_DIR', __DIR__ . '/five-point-tools/' );

require_once FPT_DIR . 'core.php';
require_once FPT_DIR . 'site-info.php';
require_once FPT_DIR . 'cache-exclusions.php';
require_once FPT_DIR . 'blocks.php';
require_once FPT_DIR . 'icons.php';
require_once FPT_DIR . 'avatars.php';
