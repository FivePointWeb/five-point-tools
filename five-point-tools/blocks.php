<?php
/**
 * Five Point Tools: Site Info blocks.
 * One dynamic block (fpt/site-info) with a variation per Site Info output, grouped under
 * "Five Point Tools" in the block inserter. The editor previews the saved Site Info values.
 */

defined( 'ABSPATH' ) || exit;

/** Block variations: shortcode tag => [title, dashicon, keywords]. */
function fpt_blocks_fields(): array {
	return array(
		'fp_phone'        => array( 'Phone', 'phone', array( 'call', 'telephone' ) ),
		'fp_phone_2'      => array( 'Phone 2', 'phone', array( 'call', 'after hours' ) ),
		'fp_email'        => array( 'Email', 'email', array( 'mail' ) ),
		'fp_address'      => array( 'Address', 'location', array( 'street', 'map', 'location' ) ),
		'fp_mailing'      => array( 'Mailing Address', 'location-alt', array( 'po box', 'post' ) ),
		'fp_hours'        => array( 'Hours', 'clock', array( 'open', 'closed', 'schedule' ) ),
		'fp_legal_name'   => array( 'Legal Name', 'building', array( 'business', 'company', 'llc' ) ),
		'fp_service_area' => array( 'Service Area', 'admin-site-alt3', array( 'region', 'serving' ) ),
		'fp_licenses'     => array( 'Licenses', 'awards', array( 'registration', 'license' ) ),
		'fp_years'        => array( 'Years in Business', 'calendar-alt', array( 'founded', 'experience' ) ),
		'fp_copyright'    => array( 'Copyright', 'shield', array( 'footer', 'rights' ) ),
		'fp_cta'          => array( 'Primary Button', 'button', array( 'call to action', 'cta' ) ),
		'fp_cta_2'        => array( 'Secondary Button', 'button', array( 'call to action', 'cta' ) ),
		'fp_gbp'          => array( 'Google Business Profile', 'google', array( 'reviews', 'map' ) ),
		'fp_stats'        => array( 'Stats', 'chart-bar', array( 'numbers', 'counter' ) ),
		'fp_stat'         => array( 'Single Stat', 'chart-line', array( 'number', 'counter', 'stat' ) ),
		'fp_announcement' => array( 'Announcement', 'megaphone', array( 'notice', 'banner' ) ),
	);
}

// Our own section in the block inserter.
add_filter(
	'block_categories_all',
	function ( $cats ) {
		if ( ! fpt_module_enabled( 'site_info' ) ) {
			return $cats;
		}
		array_unshift( $cats, array( 'slug' => 'five-point-tools', 'title' => 'Five Point Tools', 'icon' => null ) );
		return $cats;
	}
);

add_action(
	'init',
	function () {
		if ( ! fpt_module_enabled( 'site_info' ) ) {
			return;
		}
		wp_register_script(
			'fpt-blocks',
			WPMU_PLUGIN_URL . '/five-point-tools/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			FPT_VERSION,
			true
		);
		$vars = array();
		foreach ( fpt_blocks_fields() as $tag => $f ) {
			$vars[] = array(
				'name'     => $tag,
				'title'    => $f[0],
				'icon'     => $f[1],
				'keywords' => array_merge( $f[2], array( 'site info', 'five point' ) ),
			);
		}
		wp_add_inline_script(
			'fpt-blocks',
			'window.fptBlocks = ' . wp_json_encode(
				array(
					'fields'      => $vars,
					'siteInfoUrl' => admin_url( 'admin.php?page=fp-tools-site-info' ),
					'stats'       => fpt_blocks_stat_options(),
					'canEdit'     => current_user_can( 'edit_pages' ),
				)
			) . ';',
			'before'
		);
		register_block_type(
			'fpt/site-info',
			array(
				'api_version'     => 3,
				'title'           => 'Site Info',
				'category'        => 'five-point-tools',
				'editor_script'   => 'fpt-blocks',
				'render_callback' => 'fpt_blocks_render',
				'attributes'      => array(
					'field' => array(
						'type'    => 'string',
						'default' => 'fp_phone',
					),
					'n'     => array(
						'type'    => 'number',
						'default' => 1,
					),
					'show'  => array(
						'type'    => 'string',
						'default' => 'number',
					),
				),
				'supports'        => array(
					'html'       => false,
					'align'      => false,
					'color'      => array(
						'text'       => true,
						'link'       => true,
						'background' => false,
					),
					'typography' => array(
						'fontSize'   => true,
						'lineHeight' => true,
						'textAlign'  => true,
					),
					'spacing'    => array(
						'margin'  => true,
						'padding' => false,
					),
				),
			)
		);
	}
);

/** Stat choices for the Single Stat block: position => "number label". */
function fpt_blocks_stat_options(): array {
	$rows = fpt_si( 'si_stats', array() );
	$out  = array();
	if ( is_array( $rows ) ) {
		foreach ( array_values( $rows ) as $i => $r ) {
			$out[] = array(
				'value' => $i + 1,
				'label' => trim( ( $r['number'] ?? '' ) . ' ' . ( $r['label'] ?? '' ) ),
			);
		}
	}
	return $out;
}

/** Is this request the block editor asking for a preview? */
function fpt_blocks_is_editor_preview(): bool {
	return defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === $_GET['context']; // phpcs:ignore WordPress.Security.NonceVerification
}

function fpt_blocks_render( $attrs ): string {
	$tag   = sanitize_key( $attrs['field'] ?? '' );
	$codes = fpt_si_shortcodes();
	if ( ! isset( $codes[ $tag ] ) || 'fp_info' === $tag ) {
		return '';
	}
	$args = 'fp_stat' === $tag ? array( 'n' => (int) ( $attrs['n'] ?? 1 ), 'show' => 'label' === ( $attrs['show'] ?? '' ) ? 'label' : 'number' ) : array();
	$html = (string) call_user_func( $codes[ $tag ][1], $args );

	if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
		if ( ! fpt_blocks_is_editor_preview() ) {
			return ''; // Nothing to show on the live site.
		}
		$fields = fpt_blocks_fields();
		$label  = $fields[ $tag ][0] ?? 'This field';
		$why    = in_array( $tag, array( 'fp_announcement' ), true ) ? ' or is switched off' : '';
		$html   = '<span class="fpt-block-empty" style="display:inline-block;padding:6px 10px;border:1px dashed currentColor;border-radius:4px;opacity:.7;font-size:14px">' .
			esc_html( $label . ' isn\'t filled in yet' . $why . '. Add it in Five Point Tools → Site Info. Nothing shows on the live site until then.' ) .
			'</span>';
	}

	$wrapper = get_block_wrapper_attributes( array( 'class' => 'fpt-site-info fpt-' . str_replace( '_', '-', $tag ) ) );
	return '<div ' . $wrapper . '>' . $html . '</div>';
}
