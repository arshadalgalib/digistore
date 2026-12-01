<?php
/**
 * DigiStore KB — AJAX: live search, feedback, ticket suggestions.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dkb_verify() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( ! wp_verify_nonce( $nonce, DKB_NONCE ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
}

/* Live suggest (public + guests). */
add_action( 'wp_ajax_dkb_suggest', 'dkb_ajax_suggest' );
add_action( 'wp_ajax_nopriv_dkb_suggest', 'dkb_ajax_suggest' );
function dkb_ajax_suggest() {
	dkb_verify();
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
	$cat = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;
	$rows = dkb_search_articles( $q, array( 'limit' => 8, 'product_id' => $product_id, 'cat' => $cat ) );
	dkb_log_search( $q, count( $rows ) );
	wp_send_json_success( array( 'results' => $rows, 'archiveUrl' => add_query_arg( 'dkb_s', rawurlencode( $q ), get_post_type_archive_link( DKB_CPT ) ) ) );
}

/* Full results page data (used by archive template filters + pagination server-side; AJAX for faceted reload). */
add_action( 'wp_ajax_dkb_results', 'dkb_ajax_results' );
add_action( 'wp_ajax_nopriv_dkb_results', 'dkb_ajax_results' );
function dkb_ajax_results() {
	dkb_verify();
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$page = max( 1, absint( $_GET['page'] ?? 1 ) );
	$cat = absint( $_GET['cat'] ?? 0 );
	$type = sanitize_key( $_GET['type'] ?? '' );
	$product_id = absint( $_GET['product_id'] ?? 0 );

	$args = dkb_base_args( array( 'posts_per_page' => 10, 'paged' => $page ) );
	if ( '' !== $q ) {
		$args['s'] = $q;
	}
	if ( $cat ) {
		$args['tax_query'][] = array( 'taxonomy' => dkb_cat_tax(), 'field' => 'term_id', 'terms' => $cat, 'include_children' => true );
	}
	if ( '' !== $type && isset( dkb_doc_types()[ $type ] ) ) {
		$args['meta_query'][] = array( 'key' => '_dkb_doc_type', 'value' => $type, 'compare' => '=' );
	}
	if ( $product_id ) {
		$args['meta_query'][] = array( 'key' => '_dkb_products', 'value' => '"' . $product_id . '"', 'compare' => 'LIKE' );
	}
	$query = new WP_Query( $args );
	$rows = array();
	foreach ( $query->posts as $p ) {
		if ( ! dkb_can_view( $p->ID ) ) {
			continue;
		}
		$cats = get_the_terms( $p->ID, dkb_cat_tax() );
		$rows[] = array(
			'id'       => $p->ID,
			'title'    => get_the_title( $p ),
			'category' => ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '',
			'excerpt'  => get_the_excerpt( $p ) ?: wp_trim_words( wp_strip_all_tags( $p->post_content ), 22, '…' ),
			'url'      => get_permalink( $p ),
			'icon'     => get_post_meta( $p->ID, '_dkb_icon', true ) ?: 'fa-solid fa-book-open',
			'date'     => get_the_modified_date( '', $p ),
		);
	}
	wp_send_json_success( array(
		'results' => $rows,
		'total'   => (int) $query->found_posts,
		'pages'   => (int) $query->max_num_pages,
		'page'    => $page,
	) );
}

/* Helpful / not helpful feedback. */
add_action( 'wp_ajax_dkb_feedback', 'dkb_ajax_feedback' );
add_action( 'wp_ajax_nopriv_dkb_feedback', 'dkb_ajax_feedback' );
function dkb_ajax_feedback() {
	dkb_verify();
	$article_id = absint( $_POST['article_id'] ?? 0 );
	$helpful = ( 'no' === sanitize_key( $_POST['helpful'] ?? 'yes' ) ) ? 0 : 1;
	if ( ! $article_id || DKB_CPT !== get_post_type( $article_id ) || ! dkb_can_view( $article_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid article.', 'digistore' ) ), 404 );
	}
	// One vote per IP+article per day (spam guard).
	global $wpdb;
	$t = dkb_db_tables();
	$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$exists = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$t['feedback']} WHERE article_id = %d AND ip = %s AND created_at > %s LIMIT 1",
		$article_id, $ip, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS )
	) );
	if ( $exists ) {
		wp_send_json_success( array_merge( dkb_feedback_stats( $article_id ), array( 'message' => __( 'Thanks for your feedback!', 'digistore' ) ) ) );
	}
	$reason = sanitize_key( $_POST['reason'] ?? '' );
	$comment = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) ), 0, 1000 );
	$wpdb->insert( $t['feedback'], array(
		'article_id' => $article_id,
		'user_id'    => get_current_user_id(),
		'helpful'    => $helpful,
		'reason'     => $reason,
		'comment'    => $comment,
		'ip'         => $ip,
		'created_at' => current_time( 'mysql', true ),
	), array( '%d', '%d', '%d', '%s', '%s', '%s', '%s' ) );

	$key = $helpful ? '_dkb_helpful_yes' : '_dkb_helpful_no';
	update_post_meta( $article_id, $key, (int) get_post_meta( $article_id, $key, true ) + 1 );
	wp_send_json_success( array_merge( dkb_feedback_stats( $article_id ), array( 'message' => __( 'Thanks for your feedback!', 'digistore' ) ) ) );
}

/* Ticket-form suggestions: keywords + product + category → articles. */
add_action( 'wp_ajax_dkb_ticket_suggest', 'dkb_ajax_ticket_suggest' );
add_action( 'wp_ajax_nopriv_dkb_ticket_suggest', 'dkb_ajax_ticket_suggest' );
function dkb_ajax_ticket_suggest() {
	dkb_verify();
	$text = sanitize_textarea_field( wp_unslash( $_REQUEST['text'] ?? '' ) );
	$product_id = absint( $_REQUEST['product_id'] ?? 0 );
	$keywords = implode( ' ', array_slice( preg_split( '/\s+/', $text ), 0, 20 ) );
	$rows = dkb_search_articles( $keywords, array( 'limit' => 3, 'product_id' => 0 ) );
	if ( $product_id && count( $rows ) < 3 ) {
		$grouped = dkb_product_docs( $product_id, 3 );
		foreach ( $grouped as $list ) {
			foreach ( $list as $p ) {
				$dup = false;
				foreach ( $rows as $r ) {
					if ( (int) $r['id'] === (int) $p->ID ) { $dup = true; break; }
				}
				if ( $dup ) { continue; }
				$rows[] = array(
					'id' => $p->ID, 'title' => get_the_title( $p ),
					'category' => '', 'excerpt' => wp_trim_words( wp_strip_all_tags( $p->post_content ), 14, '…' ),
					'url' => get_permalink( $p ), 'relevance' => 10,
				);
				if ( count( $rows ) >= 3 ) { break 2; }
			}
		}
	}
	wp_send_json_success( array( 'results' => array_slice( $rows, 0, 3 ) ) );
}

/* Track "viewed suggested docs" before ticket submit (optional analytics). */
add_action( 'wp_ajax_dkb_ticket_viewed', 'dkb_ajax_ticket_viewed' );
function dkb_ajax_ticket_viewed() {
	dkb_verify();
	if ( ! is_user_logged_in() ) {
		wp_send_json_success( array( 'ok' => true ) );
	}
	$ids = isset( $_POST['article_ids'] ) ? array_map( 'absint', (array) $_POST['article_ids'] ) : array();
	update_user_meta( get_current_user_id(), '_dkb_ticket_viewed', array_slice( $ids, 0, 10 ) );
	wp_send_json_success( array( 'ok' => true ) );
}
