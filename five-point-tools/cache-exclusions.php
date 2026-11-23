<?php
/**
 * Five Point Tools module: Cache Exclusions.
 * Tells GridPane's page cache to skip chosen pages (option "fp_cache_exclusions").
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'fpt_modules',
	function ( $mods ) {
		$mods['cache_exclusions'] = array(
			'title'   => 'Cache Exclusions',
			'tab'     => 'Cache Exclusions',
			'cap'     => 'manage_options',
			'default' => 1,
			'intro'   => 'Keeps chosen pages out of the GridPane page cache, so visitors always get a fresh copy. Use it for pages with forms, logins or anything personal. It works by sending GridPane&rsquo;s <code>do-not-cache</code> header; it does nothing while page caching is off. Saving clears the page cache.',
			'render'  => 'fpt_ce_render',
		);
		return $mods;
	}
);

function fpt_ce_options(): array {
	$o = get_option( 'fp_cache_exclusions', array() );
	$o = is_array( $o ) ? $o : array();
	return array_merge(
		array(
			'ce_auto_forms'   => 1,
			'ce_auto_gravity' => 1,
			'ce_shortcodes'   => '',
			'ce_posts'        => array(),
			'ce_paths'        => '',
		),
		$o
	);
}

/* -------------------------------------------------------------------------
 * The rules
 * ---------------------------------------------------------------------- */

/**
 * Why a post would be skipped, or '' if it is cached normally.
 */
function fpt_ce_post_reason( int $id, ?array $o = null ): string {
	$o = $o ?? fpt_ce_options();
	if ( ! $id ) {
		return '';
	}
	if ( in_array( $id, array_map( 'intval', (array) $o['ce_posts'] ), true ) ) {
		return 'It is picked in the page list.';
	}
	$content = (string) get_post_field( 'post_content', $id );
	if ( ! empty( $o['ce_auto_forms'] ) && ( has_shortcode( $content, 'fluentform' ) || has_block( 'fluentfom/guten-block', $content ) ) ) {
		return 'It contains a Fluent Form.';
	}
	if ( ! empty( $o['ce_auto_gravity'] ) && ( has_shortcode( $content, 'gravityform' ) || has_shortcode( $content, 'gravityforms' ) || has_block( 'gravityforms/form', $content ) ) ) {
		return 'It contains a Gravity Form.';
	}
	foreach ( preg_split( '/[\s,]+/', (string) $o['ce_shortcodes'] ) as $tag ) {
		$tag = trim( $tag, " []\t" );
		if ( '' !== $tag && has_shortcode( $content, $tag ) ) {
			return 'It contains the [' . $tag . '] shortcode.';
		}
	}
	return '';
}

/**
 * Why a URL path would be skipped, or ''. Each listed path covers itself and everything under it; "/" is the homepage only.
 */
function fpt_ce_path_reason( string $uri, ?array $o = null ): string {
	$o     = $o ?? fpt_ce_options();
	$paths = trim( (string) $o['ce_paths'] );
	if ( '' === $paths ) {
		return '';
	}
	$current = '/' . trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' ) . '/';
	foreach ( preg_split( '/\R/', $paths ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$path = '/' . trim( $line, '/' ) . '/';
		if ( '//' === $path ) {
			if ( '//' === $current ) {
				return 'It matches the path "/" (homepage).';
			}
			continue;
		}
		if ( 0 === strpos( $current, $path ) ) {
			return 'It matches the path "' . rtrim( $path, '/' ) . '/".';
		}
	}
	return '';
}

add_action(
	'template_redirect',
	function () {
		if ( ! fpt_module_enabled( 'cache_exclusions' ) || is_admin() || headers_sent() ) {
			return;
		}
		$o      = fpt_ce_options();
		$reason = is_singular() ? fpt_ce_post_reason( (int) get_queried_object_id(), $o ) : '';
		if ( '' === $reason ) {
			$reason = fpt_ce_path_reason( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), $o ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		if ( '' !== $reason ) {
			header( 'do-not-cache: true' );
		}
	},
	1
);

/* -------------------------------------------------------------------------
 * Purging
 * ---------------------------------------------------------------------- */

function fpt_ce_purge_all(): bool {
	if ( ! has_action( 'rt_nginx_helper_purge_all' ) ) {
		return false;
	}
	do_action( 'rt_nginx_helper_purge_all' );
	return true;
}

// Saving the settings clears the cache, so pages cached before they were excluded don't linger.
add_action( 'update_option_fp_cache_exclusions', 'fpt_ce_purge_all' );
add_action( 'add_option_fp_cache_exclusions', 'fpt_ce_purge_all' );

add_action(
	'admin_post_fpt_purge',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.' ) );
		}
		check_admin_referer( 'fpt_purge' );
		$ok   = fpt_ce_purge_all();
		$back = wp_get_referer() ? wp_get_referer() : fpt_url( fpt_slug( 'cache_exclusions' ) );
		wp_safe_redirect( add_query_arg( 'fpt_msg', $ok ? 'purged' : 'nopurge', remove_query_arg( array( 'fpt_msg', 'fpt_check' ), $back ) ) );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * Settings screen
 * ---------------------------------------------------------------------- */

add_action(
	'admin_init',
	function () {
		register_setting( 'fpt_cache_exclusions', 'fp_cache_exclusions', array( 'sanitize_callback' => 'fpt_ce_sanitize' ) );
	}
);

function fpt_ce_sanitize( $in ): array {
	$in = is_array( $in ) ? $in : array();
	return array(
		'ce_auto_forms'   => empty( $in['ce_auto_forms'] ) ? 0 : 1,
		'ce_auto_gravity' => empty( $in['ce_auto_gravity'] ) ? 0 : 1,
		'ce_shortcodes'   => sanitize_text_field( $in['ce_shortcodes'] ?? '' ),
		'ce_posts'        => array_values( array_filter( array_map( 'absint', (array) ( $in['ce_posts'] ?? array() ) ) ) ),
		'ce_paths'        => sanitize_textarea_field( $in['ce_paths'] ?? '' ),
	);
}

function fpt_ce_switch( string $key, string $label, string $desc, array $o ) {
	printf(
		'<tr><th scope="row">%2$s</th><td><label class="fpt-switch"><input type="checkbox" name="fp_cache_exclusions[%1$s]" value="1" %3$s><span class="fpt-switch-ui" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span></label><p class="description">%4$s</p></td></tr>',
		esc_attr( $key ),
		esc_html( $label ),
		checked( ! empty( $o[ $key ] ), true, false ),
		esc_html( $desc )
	);
}

function fpt_ce_render() {
	$o      = fpt_ce_options();
	$picked = array_map( 'intval', (array) $o['ce_posts'] );
	$types  = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	?>
	<form method="post" action="options.php" class="fpt-form">
		<?php settings_fields( 'fpt_cache_exclusions' ); ?>
		<h2>Skip pages automatically</h2>
		<table class="form-table" role="presentation"><tbody>
			<?php
			fpt_ce_switch( 'ce_auto_forms', 'Pages with a Fluent Form', 'Any page or post whose content includes a Fluent Forms block or shortcode.', $o );
			fpt_ce_switch( 'ce_auto_gravity', 'Pages with a Gravity Form', 'Any page or post whose content includes a Gravity Forms block or shortcode.', $o );
			?>
			<tr>
				<th scope="row"><label for="fpt-ce-shortcodes">Other shortcodes</label></th>
				<td>
					<input type="text" id="fpt-ce-shortcodes" name="fp_cache_exclusions[ce_shortcodes]" value="<?php echo esc_attr( $o['ce_shortcodes'] ); ?>" class="regular-text" placeholder="e.g. wpforms, contact-form-7">
					<p class="description">Shortcode names separated by commas. Pages using any of them are skipped. Forms placed in a Blocksy content block or hook are not detected; pick those pages below.</p>
				</td>
			</tr>
		</tbody></table>

		<h2>Skip specific pages</h2>
		<table class="form-table" role="presentation"><tbody>
			<tr>
				<th scope="row">Pages and posts</th>
				<td>
					<input type="search" class="fpt-filter" placeholder="Filter by title" aria-label="Filter pages by title">
					<div class="fpt-pick">
						<?php
						foreach ( $types as $type ) {
							$items = get_posts(
								array(
									'post_type'   => $type->name,
									'post_status' => array( 'publish', 'private' ),
									'numberposts' => 500,
									'orderby'     => 'title',
									'order'       => 'ASC',
								)
							);
							if ( ! $items ) {
								continue;
							}
							echo '<div class="fpt-type">' . esc_html( $type->labels->name ) . '</div>';
							foreach ( $items as $p ) {
								$auto = in_array( $p->ID, $picked, true ) ? '' : fpt_ce_post_reason( $p->ID, array_merge( $o, array( 'ce_posts' => array() ) ) );
								printf(
									'<label><input type="checkbox" name="fp_cache_exclusions[ce_posts][]" value="%d" %s> %s%s</label>',
									(int) $p->ID,
									checked( in_array( $p->ID, $picked, true ), true, false ),
									esc_html( get_the_title( $p ) ? get_the_title( $p ) : '(no title)' ),
									$auto ? ' <span class="description">(already skipped: ' . esc_html( rtrim( substr( $auto, 3 ), '.' ) ) . ')</span>' : ''
								);
							}
						}
						?>
					</div>
					<p class="description">Tick any extra pages to skip, such as a support portal or members area.</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="fpt-ce-paths">URL paths</label></th>
				<td>
					<textarea id="fpt-ce-paths" name="fp_cache_exclusions[ce_paths]" rows="4" class="large-text code" placeholder="/members/"><?php echo esc_textarea( $o['ce_paths'] ); ?></textarea>
					<p class="description">One path per line. A path covers everything under it, so /members/ also skips /members/account/. A single / means the homepage only. Use this for screens that are not regular pages.</p>
				</td>
			</tr>
		</tbody></table>
		<?php submit_button( 'Save and clear cache' ); ?>
	</form>

	<div class="fpt-section">
		<h2>Check a page</h2>
		<p>See whether a page will be skipped and why. This checks the rules above; it doesn't need caching to be on.</p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( fpt_slug( 'cache_exclusions' ) ); ?>">
			<label for="fpt-check" class="screen-reader-text">Page to check</label>
			<?php
			wp_dropdown_pages(
				array(
					'name'             => 'fpt_check',
					'id'               => 'fpt-check',
					'show_option_none' => 'Choose a page',
					'selected'         => isset( $_GET['fpt_check'] ) ? absint( $_GET['fpt_check'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
					'post_status'      => array( 'publish', 'private' ),
				)
			);
			?>
			<button type="submit" class="button">Check</button>
		</form>
		<?php
		$check = isset( $_GET['fpt_check'] ) ? absint( $_GET['fpt_check'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $check > 0 ) {
			$reason = fpt_ce_post_reason( $check, $o );
			if ( '' === $reason ) {
				$reason = fpt_ce_path_reason( (string) get_permalink( $check ), $o );
			}
			printf(
				'<div class="fpt-result %s"><strong>%s</strong> %s</div>',
				$reason ? 'is-skip' : 'is-cache',
				esc_html( get_the_title( $check ) . ( $reason ? ': skipped.' : ': cached normally.' ) ),
				esc_html( $reason ? $reason : 'No rule matches this page.' )
			);
		}
		?>
	</div>

	<div class="fpt-section">
		<h2>Page cache</h2>
		<?php fpt_ce_status_table(); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
			<input type="hidden" name="action" value="fpt_purge">
			<?php wp_nonce_field( 'fpt_purge' ); ?>
			<button type="submit" class="button">Clear the page cache now</button>
		</form>
	</div>
	<?php
}

/** Small status table about the Nginx Helper setup. */
function fpt_ce_status_table() {
	$helper = class_exists( 'Nginx_Helper' ) || has_action( 'rt_nginx_helper_purge_all' );
	$opts   = get_site_option( 'rt_wp_nginx_helper_options', array() );
	$opts   = is_array( $opts ) ? $opts : array();
	$method = ( $opts['cache_method'] ?? '' ) === 'enable_redis' ? 'Redis' : ( ( $opts['cache_method'] ?? '' ) === 'enable_fastcgi' ? 'FastCGI' : 'Unknown' );
	$rows   = array(
		'Nginx Helper plugin' => $helper ? 'Active' : 'Not active: the cache can\'t be cleared from WordPress.',
		'Purging'             => ! empty( $opts['enable_purge'] ) ? 'On' : 'Off: turn on "Enable Purge" in the Nginx Helper settings.',
		'Caching method'      => $method,
		'How skipping works'  => 'Skipped pages send the header <code>do-not-cache: true</code>, and GridPane serves them fresh instead of from the cache.',
	);
	echo '<table class="widefat striped fpt-about"><tbody>';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . wp_kses( $v, array( 'code' => array() ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

/* -------------------------------------------------------------------------
 * Overview: quick cache actions
 * ---------------------------------------------------------------------- */

add_action(
	'fpt_overview_sections',
	function () {
		if ( ! fpt_module_enabled( 'cache_exclusions' ) ) {
			return;
		}
		?>
		<div class="fpt-section">
			<h2>Page cache</h2>
			<?php fpt_ce_status_table(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="fpt_purge">
				<?php wp_nonce_field( 'fpt_purge' ); ?>
				<button type="submit" class="button">Clear the page cache now</button>
				<a class="button-link" style="margin-left:12px" href="<?php echo esc_url( fpt_url( fpt_slug( 'cache_exclusions' ) ) ); ?>">Check which pages are skipped →</a>
			</form>
		</div>
		<?php
	}
);
