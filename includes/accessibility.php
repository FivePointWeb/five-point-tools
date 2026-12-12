<?php
/**
 * Five Point Tools: accessibility fixes for markup that other plugins print.
 *
 * 1. Fluent Forms radio and checkbox groups get a name. Fluent prints the
 *    question as a <label> that isn't tied to anything, so a screen reader
 *    announces the first choice with no question. The wrapper that holds the
 *    choices gets role="radiogroup" (radio) or role="group" (checkbox) and
 *    aria-labelledby pointing at the question. WCAG 1.3.1.
 * 2. Blocksy bylines stop reading the author's name twice. The avatar is a
 *    link (already out of the tab order) whose image alt repeats the name in
 *    the text link next to it. The avatar link is hidden from screen readers
 *    and its image gets empty alt. The alt is never emptied on its own: that
 *    would leave a link with no name.
 *
 * Each fix runs only through its plugin's or theme's own filter, so it does
 * nothing where Fluent Forms or Blocksy isn't active. No settings and no screen.
 * Turn one off with a filter: fpt_a11y_form_groups or fpt_a11y_byline_avatar.
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------
 * 1. Fluent Forms radio and checkbox groups
 * ------------------------------------------------------------------------ */

add_filter( 'fluentform/rendering_field_html_input_radio', 'fpt_a11y_form_group', 10, 3 );
add_filter( 'fluentform/rendering_field_html_input_checkbox', 'fpt_a11y_form_group', 10, 3 );

/**
 * Name a Fluent Forms radio or checkbox group after its question.
 *
 * Fluent's markup: div.ff-el-group > div.ff-el-input--label > label (the
 * question), then div.ff-el-input--content holding one label per choice.
 * Anything that doesn't match that shape is returned unchanged.
 *
 * @param string $html Field markup.
 * @param array  $data Field data.
 * @param object $form Form.
 */
function fpt_a11y_form_group( $html, $data = array(), $form = null ) {
	if ( ! is_string( $html ) || '' === $html || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	if ( ! apply_filters( 'fpt_a11y_form_groups', true, $data, $form ) ) {
		return $html;
	}

	// Fluent Forms 7.0 passes the field markup in place of the field data on this
	// filter (its Checkable component reassigns $data before the call), so the
	// type comes from the markup: radio inputs make a radio group.
	$data = is_array( $data ) ? $data : array();
	$role = preg_match( '/<input\b[^>]*\btype\s*=\s*["\']?radio\b/i', $html ) ? 'radiogroup' : 'group';

	// Pass 1: find the question's label (inside the label wrapper, before the choices).
	$p        = new WP_HTML_Tag_Processor( $html );
	$label_id = '';
	if ( $p->next_tag( array( 'class_name' => 'ff-el-input--label' ) ) ) {
		while ( $p->next_tag() ) {
			$tag = $p->get_tag();
			if ( 'DIV' === $tag && $p->has_class( 'ff-el-input--content' ) ) {
				break; // Reached the choices: the question has no label element.
			}
			if ( 'LABEL' === $tag && ! $p->has_class( 'ff-el-form-check-label' ) ) {
				$label_id = $p->get_attribute( 'id' );
				if ( ! is_string( $label_id ) || '' === $label_id ) {
					$label_id = wp_unique_id( 'fpt-ff-group-label-' );
					$p->set_attribute( 'id', $label_id );
				}
				break;
			}
		}
	}
	$html = $p->get_updated_html();

	// Pass 2: name the choices wrapper.
	$p = new WP_HTML_Tag_Processor( $html );
	if ( ! $p->next_tag( array( 'class_name' => 'ff-el-input--content' ) ) ) {
		return $html;
	}
	if ( null !== $p->get_attribute( 'role' ) ) {
		return $html; // Something already named it; leave it alone.
	}
	$p->set_attribute( 'role', $role );
	if ( '' !== $label_id ) {
		$p->set_attribute( 'aria-labelledby', $label_id );
	} else {
		// No visible question (label hidden in the form settings): use the field's label text.
		$text = isset( $data['settings']['label'] ) ? trim( wp_strip_all_tags( (string) $data['settings']['label'] ) ) : '';
		if ( '' === $text ) {
			return $html; // Nothing to name it with.
		}
		$p->set_attribute( 'aria-label', $text );
	}

	return $p->get_updated_html();
}

/* ---------------------------------------------------------------------------
 * 2. Blocksy byline avatar
 * ------------------------------------------------------------------------ */

add_filter( 'blocksy:post_meta:author_output', 'fpt_a11y_byline_avatar', 10, 3 );

/**
 * Hide Blocksy's byline avatar link from screen readers and empty its alt,
 * so the author's name is read once (from the text link beside it).
 *
 * Only the avatar link Blocksy already keeps out of the tab order
 * (tabindex="-1") is changed, and only when an image sits inside it.
 *
 * @param string $html       Author output.
 * @param bool   $has_avatar Whether the byline shows the avatar.
 * @param mixed  $label      Meta label.
 */
function fpt_a11y_byline_avatar( $html, $has_avatar = false, $label = '' ) {
	if ( ! $has_avatar || ! is_string( $html ) || '' === $html || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	if ( ! apply_filters( 'fpt_a11y_byline_avatar', true ) ) {
		return $html;
	}

	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'A' ) ) {
		if ( '-1' !== $p->get_attribute( 'tabindex' ) ) {
			continue;
		}
		$p->set_bookmark( 'avatar-link' );
		// The image must be the next tag, inside this link.
		if ( $p->next_tag() && 'IMG' === $p->get_tag() ) {
			$p->set_attribute( 'alt', '' );
			$p->seek( 'avatar-link' );
			$p->set_attribute( 'aria-hidden', 'true' );
		}
		$p->release_bookmark( 'avatar-link' );
		break;
	}

	return $p->get_updated_html();
}
