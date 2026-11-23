<?php
/**
 * Plugin Name: Five Point Tools
 * Description: Site tools from Five Point Web Solutions: Site Info (business details, shortcodes and blocks) and Cache Exclusions (GridPane page cache rules). Manage under Five Point Tools in the admin menu.
 * Version:     0.12.0
 * Author:      Five Point Web Solutions
 * Author URI:  https://fivepointweb.com
 */

defined( 'ABSPATH' ) || exit;

define( 'FPT_VERSION', '0.12.0' );
define( 'FPT_DIR', __DIR__ . '/five-point-tools/' );

require_once FPT_DIR . 'core.php';
require_once FPT_DIR . 'site-info.php';
require_once FPT_DIR . 'cache-exclusions.php';
require_once FPT_DIR . 'blocks.php';
