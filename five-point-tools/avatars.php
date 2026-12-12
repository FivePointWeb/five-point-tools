<?php
/**
 * Five Point Tools: custom avatars wherever an avatar URL is asked for.
 *
 * MB User Avatar only replaces the finished avatar tag (the pre_get_avatar filter).
 * Anything that asks WordPress for the avatar URL instead, such as get_avatar_url(),
 * the REST API's avatar_urls and Blocksy's bylines, still gets the Gravatar. This
 * answers those requests with the user's custom picture, at thumbnail size.
 *
 * It only acts while MB User Avatar is running and the user has a custom picture.
 * No settings and no screen.
 */

defined( 'ABSPATH' ) || exit;

/** True while MB User Avatar is running. Filter: fpt_custom_avatars. */
function fpt_av_enabled(): bool {
	return (bool) apply_filters( 'fpt_custom_avatars', class_exists( 'MBUA\\Avatar', false ) );
}

/**
 * The user behind an avatar request: a user ID, a user, a post (its author),
 * a comment (its user) or an email address. 0 when there is none.
 */
function fpt_av_user_id( $id_or_email ): int {
	if ( is_numeric( $id_or_email ) ) {
		return absint( $id_or_email );
	}
	if ( $id_or_email instanceof WP_User ) {
		return (int) $id_or_email->ID;
	}
	if ( $id_or_email instanceof WP_Post ) {
		return (int) $id_or_email->post_author;
	}
	if ( $id_or_email instanceof WP_Comment ) {
		return (int) $id_or_email->user_id;
	}
	if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
		return $user ? (int) $user->ID : 0;
	}
	return 0;
}

add_filter(
	'pre_get_avatar_data',
	function ( $args, $id_or_email ) {
		if ( isset( $args['url'] ) || ! empty( $args['force_default'] ) || ! fpt_av_enabled() ) {
			return $args;
		}
		$user_id = fpt_av_user_id( $id_or_email );
		if ( ! $user_id ) {
			return $args;
		}
		$image_id = (int) get_user_meta( $user_id, 'mbua_avatar', true );
		$url      = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : false;
		if ( ! $url ) {
			return $args; // No custom picture, or its file is gone: the Gravatar stays.
		}
		$args['url']          = $url;
		$args['found_avatar'] = true;
		return $args;
	},
	10,
	2
);
