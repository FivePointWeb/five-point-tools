<?php
/**
 * Plugin Name:       Five Point Tools
 * Plugin URI:        https://github.com/FivePointWeb/five-point-tools
 * Description:       Required for this site: Site Info shortcodes and blocks, cache rules and site icons stop working if it's deactivated or deleted. Managed by Five Point Web Solutions; manage under Five Point Tools in the admin menu.
 * Version:           1.5.0
 * Requires at least: 6.7
 * Tested up to:      7.2
 * Requires PHP:      8.2
 * Author:            Five Point Web Solutions
 * Author URI:        https://fivepointweb.com
 * Update URI:        https://github.com/FivePointWeb/five-point-tools
 */

defined( 'ABSPATH' ) || exit;

// Another copy already loaded (e.g. the old must-use copy during the move to a
// regular plugin). Stay out of its way and say so in the admin.
if ( defined( 'FPT_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html( sprintf( 'Five Point Tools %s is running from another copy, so this plugin is idle. Move the old copy out of wp-content/mu-plugins/ to finish the update.', FPT_VERSION ) )
			);
		}
	);
	return;
}

define( 'FPT_VERSION', '1.5.0' );
define( 'FPT_FILE', __FILE__ );
define( 'FPT_DIR', __DIR__ . '/includes/' );
define( 'FPT_URL', plugin_dir_url( __FILE__ ) . 'includes/' );

require_once FPT_DIR . 'core.php';
require_once FPT_DIR . 'site-info.php';
require_once FPT_DIR . 'cache-exclusions.php';
require_once FPT_DIR . 'blocks.php';
require_once FPT_DIR . 'icons.php';
require_once FPT_DIR . 'avatars.php';
require_once FPT_DIR . 'accessibility.php';
require_once FPT_DIR . 'schema-extras.php';

// Updates: checks this plugin's GitHub releases and installs the attached
// five-point-tools-X.Y.Z.zip, so updates show in WordPress and MainWP.
require_once __DIR__ . '/vendor/plugin-update-checker/plugin-update-checker.php';
$fpt_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/FivePointWeb/five-point-tools/',
	__FILE__,
	'five-point-tools'
);
$fpt_update_checker->getVcsApi()->enableReleaseAssets( '/five-point-tools-[0-9.]+\.zip$/' );
// Show the Five Point star on the Updates screen instead of WordPress's grey plug.
$fpt_update_checker->addResultFilter(
	function ( $info ) {
		if ( $info ) {
			$base        = 'https://raw.githubusercontent.com/FivePointWeb/five-point-tools/main/assets/';
			$info->icons = array(
				'1x' => $base . 'icon-128x128.png',
				'2x' => $base . 'icon-256x256.png',
			);
		}
		return $info;
	}
);
