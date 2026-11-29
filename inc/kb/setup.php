<?php
/**
 * DigiStore KB — One-click setup: Help Center page (lean PHP template) + menu link.
 *
 * No shortcodes, no Gutenberg blocks, no manual steps. The page uses
 * page-help-center.php which renders everything directly in PHP.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dkb_page_id() {
	$id = absint( get_option( 'dkb_page_id', 0 ) );
	if ( $id && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}
	return 0;
}

function dkb_setup_done() {
	return dkb_page_id() > 0;
}

/**
 * The template renders everything — page content stays empty on purpose
 * (zero parsing, zero block CSS/JS on the frontend).
 */
function dkb_page_content() {
	return '';
}

/**
 * Run setup: create page, add to Primary menu. Idempotent.
 *
 * @return int|WP_Error Page ID.
 */
function dkb_run_setup() {
	$page_id = dkb_page_id();

	if ( ! $page_id ) {
		// Reuse a trashed/existing "Help Center" page if present.
		$existing = get_page_by_path( 'help-center' );
		if ( $existing && 'trash' !== $existing->post_status ) {
			$page_id = (int) $existing->ID;
		}
	}

	if ( ! $page_id ) {
		$page_id = wp_insert_post( array(
			'post_title'   => __( 'Help Center', 'digistore' ),
			'post_name'    => 'help-center',
			'post_content' => '',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		), true );
		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}
	} else {
		// Template renders everything: clear any legacy shortcode/block content.
		$post = get_post( $page_id );
		if ( $post && '' !== trim( (string) $post->post_content ) ) {
			wp_update_post( array( 'ID' => $page_id, 'post_content' => '' ) );
		}
	}
	update_post_meta( $page_id, '_wp_page_template', 'page-help-center.php' );

	update_option( 'dkb_page_id', $page_id );

	// Add to the Primary menu (once).
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$menu_id = absint( $locations['primary'] );
		$exists  = false;
		foreach ( wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'publish' ) ) ?: array() as $item ) {
			if ( 'page' === $item->object && (int) $item->object_id === (int) $page_id ) {
				$exists = true;
				break;
			}
			if ( 'custom' === $item->object && trailingslashit( $item->url ) === trailingslashit( get_permalink( $page_id ) ) ) {
				$exists = true;
				break;
			}
		}
		if ( ! $exists ) {
			wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-title'     => __( 'Help Center', 'digistore' ),
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_id,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			) );
		}
	}

	flush_rewrite_rules();
	do_action( 'dkb_setup_completed', $page_id );
	return $page_id;
}

/* AJAX: one-click setup from notice / dashboard. */
add_action( 'wp_ajax_dkb_setup', function() {
	check_ajax_referer( 'dkb_setup', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'digistore' ) ), 403 );
	}
	$result = dkb_run_setup();
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
	}
	wp_send_json_success( array(
		'message' => __( 'Help Center is ready!', 'digistore' ),
		'url'     => get_permalink( $result ),
		'editUrl' => get_edit_post_link( $result, '' ),
	) );
} );

/* Setup status lives inside the KB Dashboard (admin.php) — no separate
   notices or hooks, so there is exactly one setup UI and no conflicts. */
