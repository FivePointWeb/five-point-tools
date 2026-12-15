<?php
/**
 * Five Point Tools module: Schema Extras.
 *
 * Adds what Slim SEO free leaves out of its structured data: a full
 * Organization (with a logo when Slim SEO skips it), the founder as a Person,
 * the real author name on posts, Service and Offer data for a pricing page,
 * and FAQPage built from core Details blocks.
 *
 * Settings live in the option "fp_schema_extras" (set by Novamira for now;
 * the tab is a read-only status screen). Does nothing without Slim SEO, while
 * Slim SEO Pro is active, or while the option is empty. Each piece does
 * nothing without its own settings.
 *
 * Built against Slim SEO 4.11.8: filters slim_seo_schema_organization,
 * slim_seo_schema_author and slim_seo_schema_graph (SlimSEO\Schema\Manager,
 * Types\Base::get_schema()).
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'fpt_modules',
	function ( $mods ) {
		$mods['schema_extras'] = array(
			'title'   => 'Schema Extras',
			'tab'     => 'Schema',
			'cap'     => 'manage_options',
			'default' => 1,
			'intro'   => 'Adds business details to the structured data Slim SEO gives search engines and AI assistants: a fuller Organization with its logo, the founder, the real author name on posts, plans and prices on a pricing page, and FAQ markup built from Details blocks. It does nothing until Five Point sets it up for this site, and nothing without Slim SEO. This tab shows what is set; there are no settings to edit here yet.',
			'render'  => 'fpt_se_render',
		);
		return $mods;
	}
);

/* -------------------------------------------------------------------------
 * Settings and checks
 * ---------------------------------------------------------------------- */

function fpt_se_settings(): array {
	$settings = get_option( 'fp_schema_extras' );
	return is_array( $settings ) ? $settings : array();
}

/** Slim SEO (free) schema code is loaded. */
function fpt_se_slim_active(): bool {
	return class_exists( 'SlimSEO\\Schema\\Manager' );
}

/** Slim SEO Pro is active. Its schema replaces or extends free's, so this module stays out of the way. */
function fpt_se_pro_active(): bool {
	$active = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	foreach ( $active as $file ) {
		if ( 0 === strpos( (string) $file, 'slim-seo-pro/' ) ) {
			return true;
		}
	}
	return false;
}

/** Slim SEO's Schema feature is on. Mirrors SlimSEO\Settings\Settings::is_feature_active(): no saved list means the defaults, which include schema. */
function fpt_se_slim_schema_on(): bool {
	$option = get_option( 'slim_seo' );
	if ( ! is_array( $option ) || empty( $option['features'] ) || ! is_array( $option['features'] ) ) {
		return true;
	}
	return in_array( 'schema', $option['features'], true );
}

/** Why the module isn't adding anything right now, or '' when it is. */
function fpt_se_idle_reason(): string {
	if ( ! fpt_module_enabled( 'schema_extras' ) ) {
		return 'The module is switched off.';
	}
	if ( ! fpt_se_slim_active() ) {
		return 'Slim SEO is not active.';
	}
	if ( fpt_se_pro_active() ) {
		return 'Slim SEO Pro is active, so its own schema settings are used instead.';
	}
	if ( ! fpt_se_slim_schema_on() ) {
		return 'Slim SEO\'s Schema feature is turned off (Settings → Slim SEO → Features).';
	}
	if ( ! fpt_se_settings() ) {
		return 'Nothing is set up for this site yet (the fp_schema_extras option is empty).';
	}
	return '';
}

add_action(
	'plugins_loaded',
	function () {
		if ( '' !== fpt_se_idle_reason() ) {
			return;
		}
		add_filter( 'slim_seo_schema_organization', 'fpt_se_organization' );
		add_filter( 'slim_seo_schema_author', 'fpt_se_author' );
		add_filter( 'slim_seo_schema_graph', 'fpt_se_graph' );
		add_filter( 'the_content', 'fpt_se_capture_content', PHP_INT_MAX );
	},
	20
);

/** The Organization @id Slim SEO uses (Types\Base: URL + "#" + context). */
function fpt_se_org_id(): string {
	return trailingslashit( home_url( '/' ) ) . '#organization';
}

/** The @id Slim SEO gives a user's Person node (Types\Person::set_user()). Reused so every reference meets one node. */
function fpt_se_person_id(): string {
	$person = fpt_se_settings()['person'] ?? array();
	$user   = empty( $person['user_id'] ) ? false : get_userdata( (int) $person['user_id'] );
	return $user ? home_url( '/#/schema/person/' . md5( $user->user_login ) ) : '';
}

function fpt_se_person_fields(): array {
	$person = fpt_se_settings()['person'] ?? array();
	return array_filter(
		array(
			'name'          => $person['name'] ?? '',
			'alternateName' => $person['alternateName'] ?? '',
			'url'           => $person['url'] ?? '',
			'image'         => $person['image'] ?? '',
			'jobTitle'      => $person['jobTitle'] ?? '',
			'description'   => $person['description'] ?? '',
			'sameAs'        => array_values( array_filter( (array) ( $person['sameAs'] ?? array() ) ) ),
			'worksFor'      => array( '@id' => fpt_se_org_id() ),
		)
	);
}

/**
 * Whether Slim SEO outputs its own logo here. Mirrors Manager::add_logo_schema() in 4.11.8,
 * which skips the logo unless the ID is an integer; get_option() and get_theme_mod() usually
 * return strings, so it is skipped on most sites.
 */
function fpt_se_slim_logo_works(): bool {
	$logo_id = get_option( 'site_icon' );
	if ( current_theme_supports( 'custom-logo' ) && has_custom_logo() ) {
		$logo_id = get_theme_mod( 'custom_logo' );
	}
	return ! empty( $logo_id ) && is_int( $logo_id ) && get_attached_file( $logo_id );
}

/* -------------------------------------------------------------------------
 * Filters
 * ---------------------------------------------------------------------- */

function fpt_se_organization( $schema ) {
	$org = fpt_se_settings()['organization'] ?? array();
	if ( empty( $org ) || ! is_array( $schema ) ) {
		return $schema;
	}

	foreach ( array( 'description', 'slogan', 'email', 'foundingDate' ) as $key ) {
		if ( ! empty( $org[ $key ] ) ) {
			$schema[ $key ] = $org[ $key ];
		}
	}

	// Only when Slim SEO didn't add its own logo (see fpt_se_slim_logo_works()).
	// Once Slim SEO's logo works, this stops on its own.
	if ( ! empty( $org['logo'] ) && empty( $schema['logo'] ) ) {
		$schema['logo']  = array(
			'@type' => 'ImageObject',
			'url'   => $org['logo'],
		);
		$schema['image'] = $org['logo'];
	}

	if ( ! empty( $org['areaServed'] ) ) {
		$schema['areaServed'] = array(
			'@type' => 'Country',
			'name'  => $org['areaServed'],
		);
	}

	$same_as = array_values( array_filter( (array) ( $org['sameAs'] ?? array() ) ) );
	if ( $same_as ) {
		$schema['sameAs'] = $same_as;
	}

	$person_id = fpt_se_person_id();
	if ( $person_id && ! empty( $org['founder_is_person'] ) ) {
		$schema['founder'] = array( '@id' => $person_id );
	}

	if ( ! empty( $org['parent']['name'] ) ) {
		$schema['parentOrganization'] = array_filter(
			array(
				'@type'        => 'Organization',
				'name'         => $org['parent']['name'],
				'url'          => $org['parent']['url'] ?? '',
				'foundingDate' => $org['parent']['foundingDate'] ?? '',
			)
		);
	}

	return $schema;
}

/** On posts and author archives: the configured person gets their real name. The page byline is untouched. */
function fpt_se_author( $schema ) {
	$person_id = fpt_se_person_id();
	if ( ! $person_id || ! is_array( $schema ) || ( $schema['@id'] ?? '' ) !== $person_id ) {
		return $schema;
	}
	unset( $schema['givenName'], $schema['familyName'] );
	return array_merge( $schema, fpt_se_person_fields() );
}

/** Keeps the rendered content of the FAQ pages so the graph filter (in wp_footer) can read their Details blocks. */
function fpt_se_capture_content( $content ) {
	$ids = array_map( 'intval', (array) ( fpt_se_settings()['faq_page_ids'] ?? array() ) );
	if ( $ids && is_singular() && in_the_loop() && is_main_query() && in_array( (int) get_the_ID(), $ids, true ) ) {
		fpt_se_store( (string) $content );
	}
	return $content;
}

function fpt_se_store( ?string $html = null ): string {
	static $stored = '';
	if ( null !== $html ) {
		$stored = $html;
	}
	return $stored;
}

/** FAQ questions from rendered core/details markup. A Details block inside an answer would cut that answer short. */
function fpt_se_faq_questions( string $html ): array {
	$questions = array();
	if ( ! preg_match_all( '#<details\b[^>]*>\s*<summary\b[^>]*>(.*?)</summary>(.*?)</details>#is', $html, $matches, PREG_SET_ORDER ) ) {
		return $questions;
	}
	foreach ( $matches as $match ) {
		$question = trim( wp_strip_all_tags( $match[1] ) );
		// Keep table cells and list items apart before the tags go.
		$answer = preg_replace( '#</(p|li|tr|td|th|h\d)>#i', ' $0 ', $match[2] );
		$answer = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $answer ) ) );
		if ( '' !== $question && '' !== $answer ) {
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
	}
	return $questions;
}

function fpt_se_service( array $service, string $url ): array {
	$currency = $service['currency'] ?? 'USD';
	$terms    = array(
		'monthly' => array( 'billed monthly', 'P1M', 'MON' ),
		'annual'  => array( 'billed annually', 'P1Y', 'ANN' ),
	);
	$offers   = array();
	foreach ( (array) $service['offers'] as $plan ) {
		foreach ( $terms as $key => $term ) {
			if ( empty( $plan[ $key ] ) ) {
				continue;
			}
			$price    = (string) $plan[ $key ];
			$offers[] = array_filter(
				array(
					'@type'              => 'Offer',
					'name'               => ( $plan['name'] ?? '' ) . ', ' . $term[0],
					'description'        => $plan['description'] ?? '',
					'url'                => $plan['url'] ?? $url,
					'price'              => $price,
					'priceCurrency'      => $currency,
					'availability'       => 'https://schema.org/InStock',
					'priceSpecification' => array(
						'@type'           => 'UnitPriceSpecification',
						'price'           => $price,
						'priceCurrency'   => $currency,
						'billingDuration' => $term[1],
						'unitCode'        => $term[2],
					),
				)
			);
		}
	}
	return array_filter(
		array(
			'@type'       => 'Service',
			'@id'         => trailingslashit( $url ) . '#service',
			'name'        => $service['name'] ?? '',
			'serviceType' => $service['serviceType'] ?? '',
			'description' => $service['description'] ?? '',
			'url'         => $url,
			'provider'    => array( '@id' => fpt_se_org_id() ),
			'areaServed'  => empty( $service['areaServed'] ) ? '' : array(
				'@type' => 'Country',
				'name'  => $service['areaServed'],
			),
			'offers'      => $offers,
		)
	);
}

function fpt_se_graph( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}
	$settings  = fpt_se_settings();
	$person_id = fpt_se_person_id();

	// Founder Person on every page, unless Slim SEO already added that person (posts, author archive).
	if ( $person_id && ! empty( $settings['organization']['founder_is_person'] ) ) {
		$ids = wp_list_pluck( array_filter( $graph, 'is_array' ), '@id' );
		if ( ! in_array( $person_id, $ids, true ) ) {
			$graph[] = array_merge(
				array(
					'@type' => 'Person',
					'@id'   => $person_id,
				),
				fpt_se_person_fields()
			);
		}
	}

	if ( ! is_singular() ) {
		return $graph;
	}
	$post_id = (int) get_queried_object_id();
	$url     = (string) get_permalink( $post_id );
	// Slim SEO keys the graph by context; use its WebPage @id (built from its canonical URL) so references meet.
	$webpage_id = $graph['webpage']['@id'] ?? trailingslashit( $url ) . '#webpage';

	$service = $settings['service'] ?? array();
	if ( ! empty( $service['page_id'] ) && (int) $service['page_id'] === $post_id && ! empty( $service['offers'] ) ) {
		$graph[] = fpt_se_service( $service, $url );
	}

	$html      = fpt_se_store();
	$questions = $html ? fpt_se_faq_questions( $html ) : array();
	if ( $questions ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => trailingslashit( $url ) . '#faq',
			'url'        => $url,
			'isPartOf'   => array( '@id' => $webpage_id ),
			'mainEntity' => $questions,
		);
	}

	return $graph;
}

/* -------------------------------------------------------------------------
 * Status tab (read-only)
 * ---------------------------------------------------------------------- */

function fpt_se_test_links( string $url ): string {
	return sprintf(
		'<a href="%s">Rich Results Test</a> · <a href="%s">Schema.org validator</a>',
		esc_url( 'https://search.google.com/test/rich-results?url=' . rawurlencode( $url ) ),
		esc_url( 'https://validator.schema.org/#url=' . rawurlencode( $url ) )
	);
}

function fpt_se_page_cell( int $id ): string {
	$post = get_post( $id );
	if ( ! $post ) {
		return sprintf( 'Page ID %d not found.', $id );
	}
	$url = (string) get_permalink( $post );
	return sprintf(
		'<a href="%s">%s</a> (ID %d, %s). %s',
		esc_url( $url ),
		esc_html( get_the_title( $post ) ),
		$id,
		esc_html( $post->post_status ),
		fpt_se_test_links( $url )
	);
}

function fpt_se_render() {
	$settings = fpt_se_settings();
	$idle     = fpt_se_idle_reason();
	$org      = $settings['organization'] ?? array();
	$person   = $settings['person'] ?? array();
	$service  = $settings['service'] ?? array();
	$faq_ids  = array_map( 'intval', (array) ( $settings['faq_page_ids'] ?? array() ) );
	$rows     = array();

	$rows['Status'] = $idle
		? '<strong>Not adding anything.</strong> ' . esc_html( $idle )
		: '<strong>Active.</strong> Adding to Slim SEO&rsquo;s structured data. ' . fpt_se_test_links( home_url( '/' ) );

	$slim_version = defined( 'SLIM_SEO_VER' ) ? ' ' . SLIM_SEO_VER : '';
	$rows['Slim SEO'] = fpt_se_slim_active() ? esc_html( 'Active' . $slim_version ) : 'Not active';

	$org_keys = array_keys( array_filter( $org ) );
	$rows['Organization'] = $org_keys
		? esc_html( implode( ', ', array_diff( $org_keys, array( 'founder_is_person', 'parent' ) ) ) ) . ( empty( $org['parent']['name'] ) ? '' : esc_html( ', parent: ' . $org['parent']['name'] ) )
		: 'Not set.';

	$logo_id   = ( current_theme_supports( 'custom-logo' ) && has_custom_logo() ) ? get_theme_mod( 'custom_logo' ) : get_option( 'site_icon' );
	$slim_why  = empty( $logo_id )
		? 'Slim SEO has no logo to use (no custom logo or site icon is set)'
		: 'Slim SEO skips the logo on this site (its <code>is_int()</code> check fails on the saved logo ID)';
	if ( fpt_se_slim_logo_works() ) {
		$rows['Logo'] = 'Slim SEO adds its own logo, so the fallback isn&rsquo;t used.';
	} elseif ( ! empty( $org['logo'] ) ) {
		$rows['Logo'] = $slim_why . ', so this module adds it: <a href="' . esc_url( $org['logo'] ) . '">' . esc_html( wp_basename( $org['logo'] ) ) . '</a>';
	} else {
		$rows['Logo'] = 'Missing: ' . lcfirst( $slim_why ) . ' and no fallback logo is set.';
	}

	$user = empty( $person['user_id'] ) ? false : get_userdata( (int) $person['user_id'] );
	if ( $user ) {
		$rows['Founder and author'] = esc_html(
			sprintf(
				'%s (user "%s")%s. On posts by this user the schema author is "%s"; the byline still shows "%s".',
				$person['name'] ?? $user->display_name,
				$user->user_login,
				empty( $org['founder_is_person'] ) ? ', not set as founder' : ', founder of the organization',
				$person['name'] ?? $user->display_name,
				$user->display_name
			)
		);
	} else {
		$rows['Founder and author'] = empty( $person ) ? 'Not set.' : 'Set, but user ID ' . (int) ( $person['user_id'] ?? 0 ) . ' doesn&rsquo;t exist, so nothing is added.';
	}

	if ( ! empty( $service['page_id'] ) ) {
		$count = 0;
		foreach ( (array) ( $service['offers'] ?? array() ) as $plan ) {
			$count += ( empty( $plan['monthly'] ) ? 0 : 1 ) + ( empty( $plan['annual'] ) ? 0 : 1 );
		}
		$rows['Service and offers'] = esc_html( sprintf( '%s: %d offers on ', $service['name'] ?? 'Service', $count ) ) . fpt_se_page_cell( (int) $service['page_id'] );
	} else {
		$rows['Service and offers'] = 'Not set.';
	}

	$rows['FAQ pages'] = $faq_ids
		? implode( '<br>', array_map( 'fpt_se_page_cell', $faq_ids ) ) . '<br>Built from each page&rsquo;s Details blocks, synced patterns included.'
		: 'Not set.';

	echo '<table class="widefat striped fpt-about"><tbody>';
	foreach ( $rows as $label => $html ) {
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), wp_kses_post( $html ) );
	}
	echo '</tbody></table>';

	if ( $settings ) {
		echo '<details class="fpt-section"><summary>Saved settings (<code>fp_schema_extras</code>)</summary>';
		echo '<pre style="background:#fff;border:1px solid #dcdcde;padding:12px;max-width:820px;overflow:auto">' . esc_html( wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
		echo '</details>';
	}
}
