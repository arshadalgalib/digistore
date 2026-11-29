<?php
/**
 * Template part: Single product sidebar rail.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
$author_name = digistore_ppo( 'author_name', get_theme_mod( 'digistore_sp_author_name', __( 'DigiStore Studio', 'digistore' ) ), $post_id );
$author_role = digistore_ppo( 'author_role', get_theme_mod( 'digistore_sp_author_role', __( 'Elite Author', 'digistore' ) ), $post_id );
$author_items = digistore_ppo( 'author_items', get_theme_mod( 'digistore_sp_author_items', '42' ), $post_id );
$author_sales = digistore_ppo( 'author_sales', get_theme_mod( 'digistore_sp_author_sales', '9.4k' ), $post_id );
$author_rating = digistore_ppo( 'author_rating', get_theme_mod( 'digistore_sp_author_rating', '4.9' ), $post_id );
$avatar_id = (int) digistore_ppo( 'author_avatar', 0, $post_id );
$profile_url = digistore_ppo( 'author_profile', '', $post_id );
$quote_text = digistore_ppo( 'quote_text', get_theme_mod( 'digistore_sp_quote_text', '' ), $post_id );
$quote_btn = digistore_ppo( 'quote_btn', get_theme_mod( 'digistore_sp_quote_btn', __( 'Get a free quote', 'digistore' ) ), $post_id );
$quote_url = digistore_ppo( 'quote_url', get_theme_mod( 'digistore_sp_quote_url', '' ) ?: ( function_exists( 'digistore_contact_url' ) ? digistore_contact_url( array( 'product' => $post_id, 'subject' => 'custom' ) ) : home_url( '/#contact' ) ), $post_id );
$initials = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $author_name ), 0, 2 ) );
if ( '' === $initials ) {
	$initials = 'DS';
}

// More from same category (dynamic).
$mini = array();
$terms = get_the_terms( $post_id, 'product_cat' );
if ( $terms && ! is_wp_error( $terms ) ) {
	$q = new WP_Query( array(
		'post_type' => 'product',
		'posts_per_page' => 3,
		'post__not_in' => array( $post_id ),
		'post_status' => 'publish',
		'no_found_rows' => true,
		'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $terms[0]->term_id ) ),
	) );
	while ( $q->have_posts() ) {
		$q->the_post();
		$mid = get_the_ID();
		$mp = function_exists( 'wc_get_product' ) ? wc_get_product( $mid ) : null;
		$mini[] = array(
			'title' => get_the_title(),
			'url'   => get_permalink(),
			'img'   => get_the_post_thumbnail_url( $mid, 'digistore-thumb' ),
			'legacy_price' => get_post_meta( $mid, '_product_price', true ),
			'price' => $mp ? wp_strip_all_tags( $mp->get_price_html() ) : ( '' !== (string) get_post_meta( $mid, '_product_price', true ) ? digistore_format_price( get_post_meta( $mid, '_product_price', true ) ) : '' ),
			'rating' => $mp ? (float) $mp->get_average_rating() : (float) get_post_meta( $mid, '_product_rating', true ),
		);
	}
	wp_reset_postdata();
}
?>
<aside class="rail">
	<?php if ( digistore_ppo_visible( 'author', $post_id ) ) : ?>
	<div class="rcard">
		<div class="author">
			<?php if ( $avatar_id && ( $av = wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) ) ) : ?>
				<img class="av" style="width:54px;height:54px;object-fit:cover" src="<?php echo esc_url( $av ); ?>" alt="<?php echo esc_attr( $author_name ); ?>">
			<?php else : ?>
				<span class="av" style="background:var(--g-brand);width:54px;height:54px;font-size:1rem"><?php echo esc_html( $initials ); ?></span>
			<?php endif; ?>
			<div>
				<h5><?php echo esc_html( $author_name ); ?> <i class="fa-solid fa-circle-check" title="<?php esc_attr_e( 'Verified author', 'digistore' ); ?>"></i></h5>
				<?php if ( $author_role ) : ?><span><?php echo esc_html( $author_role ); ?></span><?php endif; ?>
			</div>
		</div>
		<div class="astats">
			<div><b><?php echo esc_html( $author_items ); ?></b><span><?php esc_html_e( 'Items', 'digistore' ); ?></span></div>
			<div><b><?php echo esc_html( $author_sales ); ?></b><span><?php esc_html_e( 'Sales', 'digistore' ); ?></span></div>
			<div><b><?php echo esc_html( $author_rating ); ?></b><span><?php esc_html_e( 'Rating', 'digistore' ); ?></span></div>
		</div>
		<div class="rlinks">
			<?php if ( $profile_url ) : ?><a class="rlink" href="<?php echo esc_url( $profile_url ); ?>"><?php esc_html_e( 'View author profile', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
			<a class="rlink" href="#support"><?php esc_html_e( 'Ask a question', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a>
		</div>
	</div>
	<?php endif; ?>

	<?php if ( digistore_ppo_visible( 'quotecard', $post_id ) && $quote_text ) : ?>
	<div class="rcard support-card">
		<h4><i class="fa-solid fa-wand-magic-sparkles"></i> <?php esc_html_e( 'Need it customised?', 'digistore' ); ?></h4>
		<p><?php echo esc_html( $quote_text ); ?></p>
		<?php if ( $quote_btn ) : ?><a href="<?php echo esc_url( digistore_resolve_url( $quote_url, home_url( '/#contact' ) ) ); ?>" class="btn btn--white btn--sm btn--block"><?php echo esc_html( $quote_btn ); ?></a><?php endif; ?>
	</div>
	<?php endif; ?>

	<?php if ( digistore_ppo_visible( 'miniprods', $post_id ) && ! empty( $mini ) ) : ?>
	<div class="rcard">
		<h4><i class="fa-solid fa-layer-group"></i> <?php esc_html_e( 'More like this', 'digistore' ); ?></h4>
		<?php foreach ( $mini as $m ) : ?>
			<a class="mini-prod" href="<?php echo esc_url( $m['url'] ); ?>">
				<?php if ( $m['img'] ) : ?><img src="<?php echo esc_url( $m['img'] ); ?>" alt="" loading="lazy"><?php endif; ?>
				<div><h5><?php echo esc_html( $m['title'] ); ?></h5><div class="stars"><?php echo digistore_rating_stars( $m['rating'] ); // phpcs:ignore ?></div><b><?php echo wp_kses_post( $m['price'] ); ?></b></div>
			</a>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php if ( digistore_ppo_visible( 'share', $post_id ) ) : ?>
	<div class="rcard">
		<h4><i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'Share this item', 'digistore' ); ?></h4>
		<div class="share">
			<a href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( get_permalink() ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Share on X', 'digistore' ); ?>"><i class="fa-brands fa-x-twitter"></i></a>
			<a href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( get_permalink() ) ); ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
			<a href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( get_permalink() ) ); ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
			<a href="<?php echo esc_url( 'https://pinterest.com/pin/create/button/?url=' . rawurlencode( get_permalink() ) ); ?>" target="_blank" rel="noopener" aria-label="Pinterest"><i class="fa-brands fa-pinterest-p"></i></a>
			<a href="#" id="copyLink" aria-label="<?php esc_attr_e( 'Copy link', 'digistore' ); ?>"><i class="fa-solid fa-link"></i></a>
		</div>
	</div>
	<?php endif; ?>
</aside>
