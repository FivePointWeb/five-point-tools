<?php
/**
 * Five Point Tools module: Site Info.
 * Business details entered once (option "site_info") and shown anywhere with shortcodes.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'fpt_modules',
	function ( $mods ) {
		$mods['site_info'] = array(
			'title'   => 'Site Info',
			'tab'     => 'Site Info',
			'cap'     => 'edit_pages',
			'default' => 1,
			'intro'   => 'Business details used across the site: phone, address, hours, buttons, stats and the copyright line. Change them here and every page, the header and the footer update. If this module is turned off, its shortcodes show nothing. The site name and tagline stay in Settings → General, and social profiles in the Customizer.',
			'render'  => 'fpt_si_render',
		);
		return $mods;
	}
);

/** Field definitions, grouped into sections. */
function fpt_si_fields(): array {
	return array(
		'Identity'         => array(
			'si_legal_name'   => array( 'Legal business name', 'text', 'Used in the copyright line and legal pages. The public name is the Site Title.' ),
			'si_year_founded' => array( 'Year founded', 'number', 'Used to work out years in business automatically.' ),
			'si_licenses'     => array( 'Licenses / registrations', 'textarea', '' ),
		),
		'Contact'          => array(
			'si_phone'        => array( 'Main phone', 'text', '' ),
			'si_phone_2'      => array( 'Secondary or after-hours phone', 'text', '' ),
			'si_email'        => array( 'Public email', 'email', 'Leave blank unless the client wants an email address shown. Forms are preferred.' ),
			'si_street'       => array( 'Street address', 'textarea', '' ),
			'si_mailing'      => array( 'Mailing address', 'textarea', 'Only if different from the street address.' ),
			'si_map_url'      => array( 'Map link', 'url', 'The street address links here when it is set.' ),
			'si_service_area' => array( 'Service area', 'text', 'e.g. "Serving the Treasure Valley" or "Nationwide"' ),
		),
		'Hours'            => array(
			'si_hours'        => array( 'Weekly hours', 'textarea', 'One line per day or range, e.g. "Mon–Fri: 8am–5pm".' ),
			'si_closure_on'   => array( 'Show closure notice', 'switch', '' ),
			'si_closure_text' => array( 'Closure notice', 'text', 'e.g. "Closed Dec 24–26 for the holidays."' ),
		),
		'Calls to action'  => array(
			'si_cta_label'    => array( 'Primary button label', 'text', '' ),
			'si_cta_url'      => array( 'Primary button link', 'text', 'A full URL or a path like /contact/.' ),
			'si_cta2_label'   => array( 'Secondary button label', 'text', '' ),
			'si_cta2_url'     => array( 'Secondary button link', 'text', '' ),
			'si_booking_url'  => array( 'Booking or donation link', 'url', '' ),
		),
		'Online'           => array(
			'si_gbp_url'      => array( 'Google Business Profile link', 'url', 'Social profiles live in Customizer → General → Social Network Accounts.' ),
		),
		'Stats'            => array(
			'si_stats'        => array( 'Stats', 'stats', 'Shown as a row of big numbers with labels, e.g. "20+" / "Years in business".' ),
		),
		'Announcement bar' => array(
			'si_announce_on'   => array( 'Show announcement', 'switch', '' ),
			'si_announce_text' => array( 'Announcement text', 'text', '' ),
			'si_announce_url'  => array( 'Announcement link', 'text', '' ),
		),
	);
}

/** Read one Site Info value. */
function fpt_si( string $key, $default = '' ) {
	static $opt = null;
	if ( null === $opt ) {
		$opt = get_option( 'site_info', array() );
		$opt = is_array( $opt ) ? $opt : array();
	}
	return $opt[ $key ] ?? $default;
}

/* -------------------------------------------------------------------------
 * Settings screen
 * ---------------------------------------------------------------------- */

add_action(
	'admin_init',
	function () {
		register_setting( 'fpt_site_info', 'site_info', array( 'sanitize_callback' => 'fpt_si_sanitize' ) );
	}
);

// Editors can save Site Info (options.php normally needs manage_options).
add_filter( 'option_page_capability_fpt_site_info', fn() => 'edit_pages' );

function fpt_si_sanitize( $in ): array {
	$in  = is_array( $in ) ? $in : array();
	$out = array();
	foreach ( fpt_si_fields() as $fields ) {
		foreach ( $fields as $key => $f ) {
			$v = $in[ $key ] ?? '';
			switch ( $f[1] ) {
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( $v );
					break;
				case 'email':
					$out[ $key ] = sanitize_email( $v );
					break;
				case 'url':
					$out[ $key ] = esc_url_raw( trim( $v ) );
					break;
				case 'number':
					$out[ $key ] = '' === trim( (string) $v ) ? '' : (string) absint( $v );
					break;
				case 'switch':
					$out[ $key ] = empty( $v ) ? 0 : 1;
					break;
				case 'stats':
					$rows = array();
					foreach ( (array) $v as $row ) {
						$n = sanitize_text_field( $row['number'] ?? '' );
						$l = sanitize_text_field( $row['label'] ?? '' );
						if ( '' !== $n || '' !== $l ) {
							$rows[] = array( 'number' => $n, 'label' => $l );
						}
					}
					$out[ $key ] = $rows;
					break;
				default:
					$out[ $key ] = sanitize_text_field( $v );
			}
		}
	}
	return $out;
}

function fpt_si_render() {
	$opt = get_option( 'site_info', array() );
	$opt = is_array( $opt ) ? $opt : array();
	echo '<form method="post" action="options.php" class="fpt-form">';
	settings_fields( 'fpt_site_info' );
	foreach ( fpt_si_fields() as $section => $fields ) {
		echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table" role="presentation"><tbody>';
		foreach ( $fields as $key => $f ) {
			list( $label, $type, $desc ) = $f;
			$id   = 'fpt-' . $key;
			$name = 'site_info[' . $key . ']';
			$val  = $opt[ $key ] ?? '';
			echo '<tr><th scope="row">';
			if ( 'stats' !== $type && 'switch' !== $type ) {
				echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			} else {
				echo esc_html( $label );
			}
			echo '</th><td>';
			switch ( $type ) {
				case 'textarea':
					printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $val ) );
					break;
				case 'switch':
					printf( '<label class="fpt-switch"><input type="checkbox" id="%s" name="%s" value="1" %s><span class="fpt-switch-ui" aria-hidden="true"></span><span class="screen-reader-text">%s</span></label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $val ), true, false ), esc_html( $label ) );
					break;
				case 'stats':
					$rows = is_array( $val ) && $val ? array_values( $val ) : array( array( 'number' => '', 'label' => '' ) );
					echo '<div class="fpt-stats" data-name="site_info[si_stats]">';
					foreach ( $rows as $i => $row ) {
						printf(
							'<div class="fpt-stats-row"><input type="text" class="fpt-num" aria-label="Number" placeholder="20+" name="site_info[si_stats][%1$d][number]" value="%2$s"><input type="text" class="fpt-lab" aria-label="Label" placeholder="Years in business" name="site_info[si_stats][%1$d][label]" value="%3$s"><button type="button" class="button-link fpt-stats-remove">Remove</button></div>',
							(int) $i,
							esc_attr( $row['number'] ?? '' ),
							esc_attr( $row['label'] ?? '' )
						);
					}
					echo '</div><button type="button" class="button fpt-stats-add">Add a stat</button>';
					break;
				default:
					$input = in_array( $type, array( 'email', 'url', 'number' ), true ) ? $type : 'text';
					printf( '<input type="%s" id="%s" name="%s" value="%s" class="regular-text">', esc_attr( $input ), esc_attr( $id ), esc_attr( $name ), esc_attr( is_array( $val ) ? '' : $val ) );
			}
			if ( $desc ) {
				echo '<p class="description">' . esc_html( $desc ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	submit_button( 'Save Site Info' );
	echo '</form>';
}

/* -------------------------------------------------------------------------
 * Shortcodes
 * ---------------------------------------------------------------------- */

/** Shortcode list: tag => [description, callback]. Also used for the reference table. */
function fpt_si_shortcodes(): array {
	return array(
		'fp_phone'        => array( 'Main phone, as a tap-to-call link', fn() => fpt_si_tel( 'si_phone' ) ),
		'fp_phone_2'      => array( 'Secondary phone, as a tap-to-call link', fn() => fpt_si_tel( 'si_phone_2' ) ),
		'fp_email'        => array( 'Public email as a link (only when filled in)', 'fpt_sc_email' ),
		'fp_address'      => array( 'Street address, linked to the map when set', 'fpt_sc_address' ),
		'fp_mailing'      => array( 'Mailing address', fn() => fpt_si_block( 'si_mailing', 'address', 'si-mailing' ) ),
		'fp_hours'        => array( 'Weekly hours, with the closure notice when it is on', 'fpt_sc_hours' ),
		'fp_legal_name'   => array( 'Legal business name', fn() => fpt_si_span( 'si_legal_name', 'si-legal-name' ) ),
		'fp_service_area' => array( 'Service area', fn() => fpt_si_span( 'si_service_area', 'si-service-area' ) ),
		'fp_licenses'     => array( 'Licenses / registrations', fn() => fpt_si_span( 'si_licenses', 'si-licenses', true ) ),
		'fp_years'        => array( 'Years in business (from the year founded)', 'fpt_sc_years' ),
		'fp_copyright'    => array( '© year, legal name, "All rights reserved."', 'fpt_sc_copyright' ),
		'fp_cta'          => array( 'Primary button', fn() => fpt_si_button( 'si_cta_label', 'si_cta_url', 'ct-button wp-element-button si-cta' ) ),
		'fp_cta_2'        => array( 'Secondary button', fn() => fpt_si_button( 'si_cta2_label', 'si_cta2_url', 'ct-button-ghost si-cta-2' ) ),
		'fp_gbp'          => array( '"Find us on Google" link to the Business Profile', 'fpt_sc_gbp' ),
		'fp_stats'        => array( 'Row of stats', 'fpt_sc_stats' ),
		'fp_stat'         => array( 'One stat\'s number, e.g. [fp_stat n="2"] for the second stat, or [fp_stat label="States served"]. Add show="label" for its label.', 'fpt_sc_stat' ),
		'fp_announcement' => array( 'Announcement text (when it is on)', 'fpt_sc_announcement' ),
		'fp_info'         => array( 'Any single field as plain text, e.g. [fp_info field="si_service_area"]', 'fpt_sc_info' ),
	);
}

add_action(
	'init',
	function () {
		// When the module is off, the shortcodes still exist but output nothing, so no raw [fp_...] text shows on the site.
		$on = fpt_module_enabled( 'site_info' );
		foreach ( fpt_si_shortcodes() as $tag => $sc ) {
			add_shortcode( $tag, $on ? $sc[1] : '__return_empty_string' );
		}
	}
);

function fpt_si_tel( string $key ): string {
	$v = trim( (string) fpt_si( $key ) );
	if ( '' === $v ) {
		return '';
	}
	$digits = preg_replace( '/[^0-9+]/', '', $v );
	return '<a class="si-phone" href="tel:' . esc_attr( $digits ) . '">' . esc_html( $v ) . '</a>';
}

function fpt_si_span( string $key, string $class, bool $multiline = false ): string {
	$v = trim( (string) fpt_si( $key ) );
	if ( '' === $v ) {
		return '';
	}
	$v = $multiline ? nl2br( esc_html( $v ) ) : esc_html( $v );
	return '<span class="' . esc_attr( $class ) . '">' . $v . '</span>';
}

function fpt_si_block( string $key, string $tag, string $class ): string {
	$v = trim( (string) fpt_si( $key ) );
	if ( '' === $v ) {
		return '';
	}
	return '<' . $tag . ' class="' . esc_attr( $class ) . '" style="font-style:normal">' . nl2br( esc_html( $v ) ) . '</' . $tag . '>';
}

function fpt_si_button( string $label_key, string $url_key, string $class ): string {
	$l = trim( (string) fpt_si( $label_key ) );
	$u = trim( (string) fpt_si( $url_key ) );
	if ( '' === $l || '' === $u ) {
		return '';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $u ) . '">' . esc_html( $l ) . '</a>';
}

function fpt_sc_email(): string {
	$v = trim( (string) fpt_si( 'si_email' ) );
	if ( '' === $v || ! is_email( $v ) ) {
		return '';
	}
	$shown = antispambot( $v );
	return '<a class="si-email" href="mailto:' . $shown . '">' . $shown . '</a>';
}

function fpt_sc_address(): string {
	$v = trim( (string) fpt_si( 'si_street' ) );
	if ( '' === $v ) {
		return '';
	}
	$text = nl2br( esc_html( $v ) );
	$map  = trim( (string) fpt_si( 'si_map_url' ) );
	if ( $map ) {
		$text = '<a href="' . esc_url( $map ) . '">' . $text . '</a>';
	}
	return '<address class="si-address" style="font-style:normal">' . $text . '</address>';
}

function fpt_sc_hours(): string {
	$out = '';
	if ( fpt_si( 'si_closure_on' ) && trim( (string) fpt_si( 'si_closure_text' ) ) ) {
		$out .= '<strong class="si-closure">' . esc_html( fpt_si( 'si_closure_text' ) ) . '</strong><br>';
	}
	$h = trim( (string) fpt_si( 'si_hours' ) );
	if ( '' !== $h ) {
		$out .= '<span class="si-hours">' . nl2br( esc_html( $h ) ) . '</span>';
	}
	return $out;
}

function fpt_sc_years(): string {
	$y = (int) fpt_si( 'si_year_founded' );
	return $y ? (string) max( 0, (int) wp_date( 'Y' ) - $y ) : '';
}

function fpt_sc_copyright(): string {
	$name = trim( (string) fpt_si( 'si_legal_name' ) );
	$name = '' !== $name ? $name : get_bloginfo( 'name' );
	// A legal name that already ends in a period ("Inc.", "Co.") does not get a second one.
	$sep = '.' === substr( $name, -1 ) ? ' ' : '. ';
	return '&copy; ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( $name ) . $sep . 'All rights reserved.';
}

function fpt_sc_gbp(): string {
	$u = trim( (string) fpt_si( 'si_gbp_url' ) );
	return $u ? '<a class="si-gbp" href="' . esc_url( $u ) . '">Find us on Google</a>' : '';
}

function fpt_sc_stats(): string {
	$rows = fpt_si( 'si_stats', array() );
	if ( ! is_array( $rows ) || ! $rows ) {
		return '';
	}
	$out = '<div class="si-stats">';
	foreach ( $rows as $r ) {
		$out .= '<div class="si-stat"><span class="si-stat-number">' . esc_html( $r['number'] ?? '' ) . '</span><span class="si-stat-label">' . esc_html( $r['label'] ?? '' ) . '</span></div>';
	}
	$out .= '</div>';
	return $out . fpt_si_style( 'stats', '.si-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1.5rem;text-align:center}.si-stat-number{display:block;font-size:clamp(2rem,1.5rem + 2vw,3rem);font-weight:800;line-height:1.1;color:var(--theme-palette-color-2)}.si-stat-label{display:block;margin-top:.35rem;color:var(--theme-palette-color-1)}' );
}

/**
 * One stat, as plain text so it can sit inside a sentence or a styled paragraph.
 * Pick it by position (n="2") or by label (label="States served"); show="label" prints the label instead.
 */
function fpt_sc_stat( $atts = array() ): string {
	$atts = shortcode_atts( array( 'n' => 1, 'label' => '', 'show' => 'number' ), (array) $atts, 'fp_stat' );
	$rows = fpt_si( 'si_stats', array() );
	if ( ! is_array( $rows ) || ! $rows ) {
		return '';
	}
	$rows = array_values( $rows );
	$row  = null;
	$want = strtolower( trim( (string) $atts['label'] ) );
	if ( '' !== $want ) {
		foreach ( $rows as $r ) {
			if ( strtolower( trim( (string) ( $r['label'] ?? '' ) ) ) === $want ) {
				$row = $r;
				break;
			}
		}
	} else {
		$row = $rows[ max( 1, (int) $atts['n'] ) - 1 ] ?? null;
	}
	if ( ! $row ) {
		return '';
	}
	return esc_html( (string) ( 'label' === $atts['show'] ? ( $row['label'] ?? '' ) : ( $row['number'] ?? '' ) ) );
}

function fpt_sc_announcement(): string {
	$t = trim( (string) fpt_si( 'si_announce_text' ) );
	if ( ! fpt_si( 'si_announce_on' ) || '' === $t ) {
		return '';
	}
	$u   = trim( (string) fpt_si( 'si_announce_url' ) );
	$in  = $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( $t ) . '</a>' : esc_html( $t );
	return '<div class="si-announcement">' . $in . '</div>' . fpt_si_style( 'announcement', '.si-announcement{text-align:center;font-weight:600}.si-announcement a{color:inherit}' );
}

function fpt_sc_info( $atts ): string {
	$atts = shortcode_atts( array( 'field' => '' ), $atts, 'fp_info' );
	$key  = sanitize_key( $atts['field'] );
	$key  = 0 === strpos( $key, 'si_' ) ? $key : 'si_' . $key;
	$v    = fpt_si( $key );
	return is_scalar( $v ) ? esc_html( (string) $v ) : '';
}

/** Print a small style block once per page. */
function fpt_si_style( string $id, string $css ): string {
	static $done = array();
	if ( isset( $done[ $id ] ) ) {
		return '';
	}
	$done[ $id ] = true;
	return '<style>' . $css . '</style>';
}

/* -------------------------------------------------------------------------
 * Overview: shortcode reference
 * ---------------------------------------------------------------------- */

add_action(
	'fpt_overview_sections',
	function () {
		if ( ! fpt_module_enabled( 'site_info' ) ) {
			return;
		}
		echo '<div class="fpt-section"><h2>Site Info shortcodes</h2><p>Paste these into a Shortcode block, a Paragraph, or a Customizer HTML or copyright item. Empty fields output nothing. In the block editor, the same outputs are also blocks under <strong>Five Point Tools</strong> in the inserter, with a live preview.</p>';
		echo '<table class="widefat striped fpt-codes"><thead><tr><th>Shortcode</th><th>Shows</th></tr></thead><tbody>';
		foreach ( fpt_si_shortcodes() as $tag => $sc ) {
			$code = 'fp_info' === $tag ? '[fp_info field="si_service_area"]' : '[' . $tag . ']';
			printf(
				'<tr><td><code>%1$s</code><button type="button" class="button button-small fpt-copy" data-copy="%1$s">Copy</button></td><td>%2$s</td></tr>',
				esc_attr( $code ),
				esc_html( $sc[0] )
			);
		}
		echo '</tbody></table></div>';
	}
);
