<?php
/**
 * Five Point Tools module: Icons.
 * Adds this site's own SVG icons (wp-content/uploads/fp-icons/) to the Icon block
 * as the "Site Icons" collection. Needs WordPress 7.1 or later.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'fpt_modules',
	function ( $mods ) {
		$mods['icons'] = array(
			'title'   => 'Icons',
			'tab'     => 'Icons',
			'cap'     => 'manage_options',
			'default' => 1,
			'intro'   => 'Adds this site&rsquo;s own icons to the Icon block. Each SVG file in <code>wp-content/uploads/fp-icons/</code> shows up under <strong>Site Icons</strong> in the block&rsquo;s icon picker, where its color and size are set like any other icon. If this module is turned off, those icons disappear from the pages that use them until it is turned back on.',
			'render'  => 'fpt_ic_render',
		);
		return $mods;
	}
);

/** Folder that holds this site's icon files. */
function fpt_ic_dir(): string {
	$up = wp_get_upload_dir();
	return trailingslashit( $up['basedir'] ) . 'fp-icons/';
}

/** True when WordPress has the icon registration functions (7.1 and later). */
function fpt_ic_supported(): bool {
	return function_exists( 'wp_register_icon' ) && function_exists( 'wp_register_icon_collection' );
}

/**
 * SVG files in the icons folder (top level only, subfolders are ignored).
 * 'ok' maps icon name to file path; 'bad' lists files whose names WordPress would refuse.
 */
function fpt_ic_files(): array {
	static $found = null;
	if ( null !== $found ) {
		return $found;
	}
	$found = array(
		'ok'  => array(),
		'bad' => array(),
	);
	$files = glob( fpt_ic_dir() . '*.svg' );
	if ( ! $files ) {
		return $found;
	}
	sort( $files, SORT_STRING );
	foreach ( $files as $path ) {
		$name = basename( $path, '.svg' );
		if ( preg_match( '/^[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?$/', $name ) ) {
			$found['ok'][ $name ] = $path;
		} else {
			$found['bad'][] = basename( $path );
		}
	}
	return $found;
}

/** "calendar-check" becomes "Calendar check". */
function fpt_ic_label( string $name ): string {
	return ucfirst( str_replace( array( '-', '_' ), ' ', $name ) );
}

add_action(
	'init',
	function () {
		if ( ! fpt_module_enabled( 'icons' ) || ! fpt_ic_supported() ) {
			return;
		}
		$files = fpt_ic_files();
		if ( ! $files['ok'] ) {
			return;
		}
		wp_register_icon_collection(
			'fp',
			array(
				'label'       => 'Site Icons',
				'description' => 'Icons added for this site.',
			)
		);
		foreach ( $files['ok'] as $name => $path ) {
			wp_register_icon(
				'fp/' . $name,
				array(
					'label'     => fpt_ic_label( $name ),
					'file_path' => $path,
				)
			);
		}
	}
);

/* -------------------------------------------------------------------------
 * Checks for the admin screen
 * ---------------------------------------------------------------------- */

/** Tags (with counts), attributes per tag and fill values found in a piece of SVG. */
function fpt_ic_markup( string $svg ): array {
	$out = array(
		'tags'  => array(),
		'attrs' => array(),
		'fills' => array(),
	);
	$p = new WP_HTML_Tag_Processor( $svg );
	while ( $p->next_tag() ) {
		$tag                 = strtolower( (string) $p->get_tag() );
		$out['tags'][ $tag ] = ( $out['tags'][ $tag ] ?? 0 ) + 1;
		foreach ( (array) $p->get_attribute_names_with_prefix( '' ) as $attr ) {
			$out['attrs'][ $tag ][ strtolower( $attr ) ] = true;
		}
		$fill = $p->get_attribute( 'fill' );
		if ( is_string( $fill ) && '' !== $fill ) {
			$out['fills'][ $tag ][] = strtolower( trim( $fill ) );
		}
	}
	return $out;
}

/**
 * What WordPress will change in an icon file, in plain words. An empty list means the
 * file is used exactly as it is.
 */
function fpt_ic_check( string $name, string $path ): array {
	$raw  = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
	$icon = WP_Icons_Registry::get_instance()->get_registered_icon( 'fp/' . $name );
	if ( '' === $raw || ! is_array( $icon ) || empty( $icon['content'] ) ) {
		return array( 'WordPress could not read this file, so the icon is empty.' );
	}

	$before = fpt_ic_markup( $raw );
	$after  = fpt_ic_markup( (string) $icon['content'] );
	$notes  = array();

	$lost_tags = array();
	foreach ( $before['tags'] as $tag => $count ) {
		if ( $count > ( $after['tags'][ $tag ] ?? 0 ) ) {
			$lost_tags[] = '<' . $tag . '>';
		}
	}
	if ( $lost_tags ) {
		$kept    = array_diff( array_keys( $after['tags'] ), array( 'svg' ) );
		$notes[] = 'WordPress removes ' . implode( ', ', $lost_tags ) . '.' . ( $kept ? ' It keeps <' . implode( '>, <', $kept ) . '> in this file.' : '' ) . ' Convert other shapes to paths first.';
	}

	// Shapes WordPress keeps in this file: path and polygon on 7.1; 7.2 also keeps rect and circle.
	$shapes = array_diff( array_keys( $after['tags'] ), array( 'svg' ) );

	$lost_attrs = array();
	foreach ( array_merge( array( 'svg' ), $shapes ) as $tag ) {
		foreach ( array_keys( $before['attrs'][ $tag ] ?? array() ) as $attr ) {
			$matters = 'svg' !== $tag || 'fill' === $attr || 'style' === $attr || 0 === strpos( $attr, 'stroke' );
			if ( $matters && empty( $after['attrs'][ $tag ][ $attr ] ) ) {
				$lost_attrs[ $attr ] = true;
			}
		}
	}
	if ( $lost_attrs ) {
		$notes[] = 'WordPress removes these settings: ' . implode( ', ', array_keys( $lost_attrs ) ) . '. Lines must be converted to filled shapes first.';
	}

	$fixed = array();
	foreach ( $shapes as $tag ) {
		foreach ( $after['fills'][ $tag ] ?? array() as $fill ) {
			if ( 'currentcolor' !== $fill && 'none' !== $fill ) {
				$fixed[ $fill ] = true;
			}
		}
	}
	if ( $fixed ) {
		$notes[] = 'It has a fixed color (' . implode( ', ', array_keys( $fixed ) ) . '), so the block&rsquo;s color setting will not change it.';
	}

	return $notes;
}

/* -------------------------------------------------------------------------
 * Admin screen
 * ---------------------------------------------------------------------- */

function fpt_ic_render() {
	if ( ! fpt_ic_supported() ) {
		echo '<div class="notice notice-warning inline"><p>Site icons need WordPress 7.1 or later. This site runs ' . esc_html( get_bloginfo( 'version' ) ) . ', so no icons are added yet.</p></div>';
		return;
	}

	$files  = fpt_ic_files();
	$count  = count( $files['ok'] );
	$folder = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( fpt_ic_dir() ) );
	?>
	<h2>Icons on this site</h2>
	<p>
		<?php
		if ( $count ) {
			echo esc_html( sprintf( 1 === $count ? '%d icon is available in the Icon block.' : '%d icons are available in the Icon block.', $count ) );
		} else {
			echo 'No icons have been added yet.';
		}
		?>
		Folder: <code><?php echo esc_html( $folder ); ?></code>
	</p>

	<?php if ( $count ) : ?>
		<table class="widefat striped" style="max-width:820px">
			<thead>
				<tr>
					<th scope="col" style="width:64px">Icon</th>
					<th scope="col">Name</th>
					<th scope="col">File</th>
					<th scope="col">Check</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $files['ok'] as $name => $path ) : ?>
					<?php $notes = fpt_ic_check( $name, $path ); ?>
					<tr>
						<td style="color:#1d2327"><?php echo wp_get_icon( 'fp/' . $name, array( 'size' => 32 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized by the WordPress icon registry. ?></td>
						<td><?php echo esc_html( fpt_ic_label( $name ) ); ?></td>
						<td><code><?php echo esc_html( basename( $path ) ); ?></code></td>
						<td>
							<?php if ( $notes ) : ?>
								<strong>Needs attention.</strong>
								<?php foreach ( $notes as $note ) : ?>
									<br><?php echo esc_html( html_entity_decode( $note, ENT_QUOTES, 'UTF-8' ) ); ?>
								<?php endforeach; ?>
							<?php else : ?>
								Ready
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if ( $files['bad'] ) : ?>
		<h2>Files that were not added</h2>
		<p>WordPress only accepts icon file names made of lowercase letters, digits and hyphens. Rename these to add them:</p>
		<ul class="ul-disc">
			<?php foreach ( $files['bad'] as $file ) : ?>
				<li><code><?php echo esc_html( $file ); ?></code></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<h2>Using an icon</h2>
	<ol>
		<li>In the editor, add an <strong>Icon</strong> block and open its icon picker.</li>
		<li>Choose an icon under <strong>Site Icons</strong>.</li>
		<li>Set its color under Color &rarr; Text (a theme color or a custom one) and its size under Dimensions &rarr; Width.</li>
	</ol>
	<p>Need another icon? Ask Five Point Web Solutions and it will be added here.</p>
	<?php
}
