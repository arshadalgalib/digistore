<?php
/**
 * Template part: Product reviews (WooCommerce-native summary + comments).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'reviews', $post_id ) ) {
	return;
}
$title = get_theme_mod( 'digistore_sp_reviews_title', __( 'Customer reviews', 'digistore' ) );
$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
$rating  = $product ? (float) $product->get_average_rating() : (float) get_post_meta( $post_id, '_product_rating', true );
$rcount  = $product ? (int) $product->get_review_count() : 0;

// Distribution from real WooCommerce rating counts or approved review comments (never fabricated).
$dist = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
if ( $product && method_exists( $product, 'get_rating_counts' ) ) {
	$wc_counts = (array) $product->get_rating_counts();
	foreach ( $wc_counts as $star_val => $star_cnt ) {
		$star_int = (int) $star_val;
		if ( $star_int >= 1 && $star_int <= 5 ) {
			$dist[ $star_int ] = (int) $star_cnt;
		}
	}
}
if ( 0 === array_sum( $dist ) ) {
	$comments = get_approved_comments( $post_id, array( 'order' => 'DESC', 'number' => 200 ) );
	foreach ( $comments as $c ) {
		$r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		if ( $r >= 1 && $r <= 5 ) {
			$dist[ $r ]++;
		}
	}
}
$total_rated = array_sum( $dist );
if ( $total_rated > 0 ) {
	foreach ( $dist as $k => $v ) {
		$dist[ $k ] = (int) round( $v / $total_rated * 100 );
	}
}
?>
<section class="block rv" id="reviews">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-comment-dots"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>

	<div class="rsum">
		<div class="rsum__big">
			<b><?php echo esc_html( number_format( $rating, 1 ) ); ?></b>
			<div class="stars"><?php echo digistore_rating_stars( $rating ); // phpcs:ignore ?></div>
			<span><?php echo esc_html( sprintf( _n( 'Based on %d review', 'Based on %d reviews', max( $rcount, $total_rated ), 'digistore' ), max( $rcount, $total_rated ) ) ); ?></span>
		</div>
		<div class="bars">
			<?php foreach ( array( 5, 4, 3, 2, 1 ) as $star ) : ?>
				<div class="bar"><span><?php echo esc_html( sprintf( __( '%d star', 'digistore' ), $star ) ); ?></span><div class="bar__t"><div class="bar__f" data-w="<?php echo esc_attr( $dist[ $star ] ); ?>"></div></div><b><?php echo esc_html( $dist[ $star ] ); ?>%</b></div>
			<?php endforeach; ?>
		</div>
	</div>

	<?php if ( comments_open() ) {
		comments_template();
	} ?>
</section>
