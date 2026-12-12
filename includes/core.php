<?php
/**
 * Five Point Tools: module registry, admin menu, tabs and the Overview screen.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registered modules. Each module file adds itself here.
 * Keys: title, tab (menu label), cap, intro, render (callable), default (on/off).
 */
function fpt_modules(): array {
	return apply_filters( 'fpt_modules', array() );
}

/** Saved on/off state for each module. Missing entries fall back to the module default. */
function fpt_module_enabled( string $id ): bool {
	$mods  = fpt_modules();
	$state = get_option( 'fpt_modules', array() );
	if ( is_array( $state ) && array_key_exists( $id, $state ) ) {
		return (bool) $state[ $id ];
	}
	return ! empty( $mods[ $id ]['default'] );
}

/** Slug of a module's admin screen. */
function fpt_slug( string $id ): string {
	return 'fp-tools-' . str_replace( '_', '-', $id );
}

/** URL of a screen inside Five Point Tools. */
function fpt_url( string $slug = 'fp-tools', array $args = array() ): string {
	return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
}

/* -------------------------------------------------------------------------
 * Menu
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M10 1.5l2.6 5.6 6.1.6-4.6 4.1 1.3 6-5.4-3.1-5.4 3.1 1.3-6L1.3 7.7l6.1-.6z"/></svg>' );

		add_menu_page( 'Five Point Tools', 'Five Point Tools', 'edit_pages', 'fp-tools', 'fpt_render_page', $icon, 59 );
		add_submenu_page( 'fp-tools', 'Five Point Tools', 'Overview', 'manage_options', 'fp-tools', 'fpt_render_page' );

		foreach ( fpt_modules() as $id => $m ) {
			if ( fpt_module_enabled( $id ) ) {
				add_submenu_page( 'fp-tools', $m['title'] . ' – Five Point Tools', $m['tab'], $m['cap'], fpt_slug( $id ), 'fpt_render_page' );
			}
		}
	}
);

/** Tabs the current user may see, keyed by page slug. */
function fpt_tabs(): array {
	$tabs = array();
	if ( current_user_can( 'manage_options' ) ) {
		$tabs['fp-tools'] = 'Overview';
	}
	foreach ( fpt_modules() as $id => $m ) {
		if ( fpt_module_enabled( $id ) && current_user_can( $m['cap'] ) ) {
			$tabs[ fpt_slug( $id ) ] = $m['tab'];
		}
	}
	return $tabs;
}

/** Shared page shell: heading, tabs, notices, then the active screen. */
function fpt_render_page() {
	$tabs = fpt_tabs();
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'fp-tools'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'fp-tools' === $page && ! current_user_can( 'manage_options' ) ) {
		$page = (string) array_key_first( $tabs ); // Editors land on their first tab (Site Info).
	}
	if ( ! isset( $tabs[ $page ] ) ) {
		wp_die( esc_html__( 'You do not have access to this screen.' ) );
	}

	echo '<div class="wrap fpt-wrap">';
	echo '<h1 class="fpt-title"><span class="fpt-star" aria-hidden="true">★</span> Five Point Tools</h1>';
	echo '<nav class="nav-tab-wrapper fpt-tabs" aria-label="Five Point Tools sections">';
	foreach ( $tabs as $slug => $label ) {
		printf(
			'<a href="%s" class="nav-tab%s"%s>%s</a>',
			esc_url( fpt_url( $slug ) ),
			$slug === $page ? ' nav-tab-active' : '',
			$slug === $page ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	echo '</nav>';

	settings_errors();
	fpt_admin_notice();

	if ( 'fp-tools' === $page ) {
		fpt_render_overview();
	} else {
		foreach ( fpt_modules() as $id => $m ) {
			if ( fpt_slug( $id ) === $page ) {
				echo '<div class="fpt-intro"><p>' . wp_kses_post( $m['intro'] ) . '</p></div>';
				call_user_func( $m['render'] );
			}
		}
	}
	echo '</div>';
}

/** One-off notices passed back in the URL after an action. */
function fpt_admin_notice() {
	$msg = isset( $_GET['fpt_msg'] ) ? sanitize_key( wp_unslash( $_GET['fpt_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$messages = array(
		'purged'  => array( 'success', 'The page cache was cleared.' ),
		'nopurge' => array( 'warning', 'The page cache could not be cleared because the Nginx Helper plugin is not active.' ),
		'modules' => array( 'success', 'Modules saved.' ),
	);
	if ( isset( $messages[ $msg ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
	}
}

/* -------------------------------------------------------------------------
 * Overview
 * ---------------------------------------------------------------------- */

function fpt_render_overview() {
	$mods = fpt_modules();
	?>
	<div class="fpt-intro">
		<p>Tools Five Point Web Solutions adds to every site we build. Turn a module off and its screen disappears and it stops affecting the site; its saved settings are kept, so turning it back on restores everything.</p>
	</div>

	<h2>Modules</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="fpt_save_modules">
		<?php wp_nonce_field( 'fpt_save_modules' ); ?>
		<div class="fpt-cards">
			<?php foreach ( $mods as $id => $m ) : ?>
				<div class="fpt-card">
					<label class="fpt-switch">
						<input type="checkbox" name="modules[<?php echo esc_attr( $id ); ?>]" value="1" <?php checked( fpt_module_enabled( $id ) ); ?>>
						<span class="fpt-switch-ui" aria-hidden="true"></span>
						<strong><?php echo esc_html( $m['title'] ); ?></strong>
					</label>
					<p><?php echo wp_kses_post( $m['intro'] ); ?></p>
					<?php if ( fpt_module_enabled( $id ) && current_user_can( $m['cap'] ) ) : ?>
						<p><a href="<?php echo esc_url( fpt_url( fpt_slug( $id ) ) ); ?>">Open <?php echo esc_html( $m['tab'] ); ?> →</a></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php submit_button( 'Save modules' ); ?>
	</form>

	<?php do_action( 'fpt_overview_sections' ); ?>

	<h2>About</h2>
	<table class="widefat striped fpt-about">
		<tbody>
			<tr><th scope="row">Version</th><td><?php echo esc_html( FPT_VERSION ); ?></td></tr>
			<tr><th scope="row">Installed as</th><td>Plugin (<code>wp-content/plugins/five-point-tools/</code>), updated from GitHub releases like any other plugin. Turn modules off here, not by deactivating the plugin: deactivating it stops every module at once.</td></tr>
			<tr><th scope="row">Support</th><td>Five Point Web Solutions · <a href="https://fivepointweb.com/support/" target="_blank" rel="noopener">fivepointweb.com/support</a></td></tr>
		</tbody>
	</table>
	<?php
}

add_action(
	'admin_post_fpt_save_modules',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.' ) );
		}
		check_admin_referer( 'fpt_save_modules' );
		$posted = isset( $_POST['modules'] ) ? (array) wp_unslash( $_POST['modules'] ) : array();
		$state  = array();
		foreach ( array_keys( fpt_modules() ) as $id ) {
			$state[ $id ] = ! empty( $posted[ $id ] ) ? 1 : 0;
		}
		update_option( 'fpt_modules', $state, true );
		wp_safe_redirect( fpt_url( 'fp-tools', array( 'fpt_msg' => 'modules' ) ) );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * Admin styles and scripts (only on Five Point Tools screens)
 * ---------------------------------------------------------------------- */

function fpt_is_tools_screen(): bool {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return 0 === strpos( $page, 'fp-tools' );
}

add_action(
	'admin_head',
	function () {
		if ( ! fpt_is_tools_screen() ) {
			return;
		}
		?>
		<style>
			.fpt-wrap { max-width: 1100px; }
			.fpt-title { display: flex; align-items: center; gap: 8px; }
			.fpt-star { color: #b01e33; font-size: 22px; line-height: 1; }
			.fpt-tabs { margin-bottom: 20px; }
			.fpt-intro { background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #0d3c61; padding: 4px 16px; margin: 0 0 20px; max-width: 820px; }
			.fpt-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
			.fpt-card { background: #fff; border: 1px solid #dcdcde; border-radius: 6px; padding: 16px 18px; }
			.fpt-card p { margin: 8px 0 0; color: #50575e; }
			.fpt-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; }
			.fpt-switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
			.fpt-switch-ui { width: 36px; height: 20px; border-radius: 10px; background: #8c8f94; position: relative; flex-shrink: 0; transition: background .15s; }
			.fpt-switch-ui::after { content: ""; position: absolute; top: 3px; left: 3px; width: 14px; height: 14px; border-radius: 50%; background: #fff; transition: transform .15s; }
			.fpt-switch input:checked + .fpt-switch-ui { background: #2271b1; }
			.fpt-switch input:checked + .fpt-switch-ui::after { transform: translateX(16px); }
			.fpt-switch input:focus-visible + .fpt-switch-ui { outline: 2px solid #2271b1; outline-offset: 2px; }
			.fpt-section { margin-top: 28px; }
			.fpt-form .form-table th { width: 230px; }
			.fpt-form h2 { margin-top: 32px; padding-top: 16px; border-top: 1px solid #dcdcde; }
			.fpt-form h2:first-of-type { border-top: 0; padding-top: 0; }
			.fpt-stats-row { display: flex; gap: 8px; margin-bottom: 8px; align-items: center; }
			.fpt-stats-row input.fpt-num { width: 110px; }
			.fpt-stats-row input.fpt-lab { width: 260px; }
			.fpt-pick { max-height: 260px; overflow: auto; border: 1px solid #dcdcde; background: #fff; padding: 8px 12px; max-width: 520px; }
			.fpt-pick label { display: block; padding: 2px 0; }
			.fpt-pick .fpt-type { font-weight: 600; margin: 8px 0 2px; color: #50575e; }
			.fpt-filter { margin-bottom: 6px; width: 100%; max-width: 520px; }
			.fpt-codes td code { user-select: all; }
			.fpt-copy { margin-left: 6px !important; }
			.fpt-result { margin-top: 10px; padding: 10px 14px; background: #fff; border: 1px solid #dcdcde; max-width: 820px; }
			.fpt-result.is-skip { border-left: 4px solid #00a32a; }
			.fpt-result.is-cache { border-left: 4px solid #8c8f94; }
			.fpt-about th { width: 160px; }
		</style>
		<?php
	}
);

add_action(
	'admin_footer',
	function () {
		if ( ! fpt_is_tools_screen() ) {
			return;
		}
		?>
		<script>
		( function () {
			// Copy buttons for shortcodes.
			document.querySelectorAll( '.fpt-copy' ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					var text = btn.getAttribute( 'data-copy' );
					var done = function () { var t = btn.textContent; btn.textContent = 'Copied'; setTimeout( function () { btn.textContent = t; }, 1200 ); };
					if ( navigator.clipboard ) { navigator.clipboard.writeText( text ).then( done ); }
				} );
			} );
			// Stats rows: add and remove.
			var list = document.querySelector( '.fpt-stats' );
			if ( list ) {
				var add = document.querySelector( '.fpt-stats-add' );
				var name = list.getAttribute( 'data-name' );
				var next = list.querySelectorAll( '.fpt-stats-row' ).length;
				var bind = function ( row ) { row.querySelector( '.fpt-stats-remove' ).addEventListener( 'click', function () { row.remove(); } ); };
				list.querySelectorAll( '.fpt-stats-row' ).forEach( bind );
				add.addEventListener( 'click', function () {
					var i = next++;
					var row = document.createElement( 'div' );
					row.className = 'fpt-stats-row';
					row.innerHTML = '<input type="text" class="fpt-num" aria-label="Number" placeholder="20+" name="' + name + '[' + i + '][number]">' +
						'<input type="text" class="fpt-lab" aria-label="Label" placeholder="Years in business" name="' + name + '[' + i + '][label]">' +
						'<button type="button" class="button-link fpt-stats-remove">Remove</button>';
					list.appendChild( row );
					bind( row );
					row.querySelector( 'input' ).focus();
				} );
			}
			// Filter for the page picker.
			var filter = document.querySelector( '.fpt-filter' );
			if ( filter ) {
				filter.addEventListener( 'input', function () {
					var q = filter.value.toLowerCase();
					document.querySelectorAll( '.fpt-pick label' ).forEach( function ( l ) {
						l.style.display = l.textContent.toLowerCase().indexOf( q ) > -1 ? '' : 'none';
					} );
				} );
			}
		} )();
		</script>
		<?php
	}
);
