<?php
/**
 * Template part: WooCommerce-aware Product Card (shop.html design).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data = ! empty( $args ) ? $args : array();

// Demo-array BC (homepage fallback when no products exist).
if ( ! empty( $data['id'] ) && is_array( $data ) && ! isset( $data['is_post'] ) ) {
	$p_id       = $data['id'];
	$title      = $data['title'];
	$archive    = get_post_type_archive_link( 'product' );
	$url        = $archive ? $archive : home_url( '/#products' );
	$cat_label  = $data['cat_label'];
	$cat_slugs  = ! empty( $data['cat'] ) ? sanitize_title( $data['cat'] ) : '';
	$desc       = $data['desc'];
	$price      = $data['price'];
	$old_price  = ! empty( $data['old_price'] ) ? $data['old_price'] : 0;
	$rating     = ! empty( $data['rating'] ) ? (float) $data['rating'] : 5.0;
	$reviews    = 0;
	$sales      = ! empty( $data['sales'] ) ? (int) $data['sales'] : 0;
	$badge      = ! empty( $data['badge'] ) ? $data['badge'] : '';
	$badge_type = ! empty( $data['badge_type'] ) ? $data['badge_type'] : 'hot';
	$img_url    = ! empty( $data['img'] ) ? $data['img'] : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800';
	$delay      = isset( $data['index'] ) ? ( (int) $data['index'] % 6 ) : 0;
	$wc_product = null;
	$ptype      = 'simple';
	$in_stock   = true;
	$sku        = '';
} else {
	$post_id    = get_the_ID();
	$wc_product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
	$p_id       = $post_id;
	$title      = get_the_title();
	$url        = get_permalink();
	$terms      = get_the_terms( $post_id, 'product_cat' );
	$cat_label  = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Digital Asset', 'digistore' );
	$cat_slugs  = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? implode( ' ', array_map( 'sanitize_title', wp_list_pluck( $terms, 'slug' ) ) ) : '';
	$desc       = wp_strip_all_tags( get_the_excerpt() );
	if ( '' === $desc && $wc_product ) {
		$desc = wp_strip_all_tags( $wc_product->get_short_description() );
	}

	if ( $wc_product ) {
		$ptype    = $wc_product->get_type();
		$rating   = (float) $wc_product->get_average_rating();
		$reviews  = (int) $wc_product->get_review_count();
		$sales    = (int) $wc_product->get_total_sales();
		$in_stock = $wc_product->is_in_stock();
		$sku      = $wc_product->get_sku();
		$img_id   = $wc_product->get_image_id();
		$img_url  = $img_id ? wp_get_attachment_image_url( $img_id, 'digistore-card' ) : get_the_post_thumbnail_url( $post_id, 'digistore-card' );
	} else {
		$rating  = (float) get_post_meta( $post_id, '_product_rating', true );
		$rating  = $rating ? $rating : 0;
		$reviews = 0;
		$sales   = (int) get_post_meta( $post_id, '_product_sales', true );
		$img_url = get_the_post_thumbnail_url( $post_id, 'digistore-card' );
		$ptype   = 'simple';
		$in_stock = true;
		$sku     = '';
	}
	if ( ! $img_url ) {
		$img_url = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800';
	}

	// Badges: sale % > featured > new > top-rated (customizer-toggled).
	$badge = '';
	$badge_type = 'hot';
	$show_sale = get_theme_mod( 'digistore_shop_badge_sale', true );
	$show_new  = get_theme_mod( 'digistore_shop_badge_new', true );
	$show_feat = get_theme_mod( 'digistore_shop_badge_featured', true );
	$show_top  = get_theme_mod( 'digistore_shop_badge_top', true );
	if ( $wc_product && $show_sale && $wc_product->is_on_sale() ) {
		$reg = (float) $wc_product->get_regular_price();
		$act = (float) $wc_product->get_price();
		if ( $reg > 0 && $act < $reg ) {
			$badge      = '-' . round( ( 1 - $act / $reg ) * 100 ) . '%';
			$badge_type = 'sale';
		} else {
			$badge      = __( 'Sale', 'digistore' );
			$badge_type = 'sale';
		}
	} elseif ( $wc_product && $show_feat && $wc_product->is_featured() ) {
		$badge      = __( 'Featured', 'digistore' );
		$badge_type = 'top';
	} elseif ( $show_new && ( time() - get_post_time( 'U', true, $post_id ) ) < absint( get_theme_mod( 'digistore_shop_badge_new_days', 30 ) ) * DAY_IN_SECONDS ) {
		$badge      = __( 'New', 'digistore' );
		$badge_type = 'new';
	} elseif ( $show_top && $rating >= 4.8 && $reviews > 0 ) {
		$badge      = __( 'Top rated', 'digistore' );
		$badge_type = 'top';
	} else {
		$legacy_badge = function_exists( 'digistore_ppo' ) ? digistore_ppo( 'badge1_text', '', $post_id ) : '';
		if ( $legacy_badge ) {
			$badge      = $legacy_badge;
			$badge_type = function_exists( 'digistore_ppo' ) ? digistore_ppo( 'badge1_type', 'hot', $post_id ) : 'hot';
		} else {
			$legacy_badge = get_post_meta( $post_id, '_product_badge', true );
			if ( $legacy_badge ) {
				$badge      = $legacy_badge;
				$badge_type = get_post_meta( $post_id, '_product_badge_type', true ) ?: 'hot';
			}
		}
	}

	$delay = isset( $data['index'] ) ? ( (int) $data['index'] % 6 ) : 0;
}

// Wishlist state (localStorage-driven; server merge on account page).
$wish_on = false;

/*
 * Fire the standard WooCommerce loop hooks for real products. Core callbacks
 * that output the link/thumbnail/title/rating/price/add-to-cart are detached
 * while this card renders so the theme's own markup is not duplicated, then
 * restored afterwards. This keeps shortcodes and other WC loops untouched.
 */
$fire_loop_hooks = is_object( $wc_product ) && is_a( $wc_product, 'WC_Product' );
$loop_callbacks  = $fire_loop_hooks ? digistore_wc_suspend_loop_callbacks() : array();
$wc_classes      = ( $fire_loop_hooks && function_exists( 'wc_get_product_class' ) )
	? array_diff( wc_get_product_class( '', $wc_product ), array( 'product' ) )
	: array();
$article_classes = trim( 'card product ' . implode( ' ', array_map( 'sanitize_html_class', $wc_classes ) ) );
?>
<?php
$placeholder_svg = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6C63F1"/><stop offset="1" stop-color="#EC4899"/></linearGradient></defs><rect width="800" height="500" fill="url(#g)"/><g fill="none" stroke="#ffffff" stroke-width="10" opacity="0.85"><rect x="330" y="190" width="140" height="110" rx="12"/><circle cx="365" cy="225" r="10" fill="#fff" stroke="none"/><path d="M330 300l45-45 30 30 25-25 40 40z" fill="#fff" stroke="none"/></g></svg>' );
?>
<article class="<?php echo esc_attr( $article_classes ); ?>" style="--i:<?php echo esc_attr( $delay ); ?>" data-id="<?php echo esc_attr( $p_id ); ?>"<?php echo ! empty( $cat_slugs ) ? ' data-cat="' . esc_attr( $cat_slugs ) . '"' : ''; ?><?php echo $sku ? ' data-sku="' . esc_attr( $sku ) . '"' : ''; ?>>
	<?php if ( $fire_loop_hooks ) { do_action( 'woocommerce_before_shop_loop_item' ); } ?>
	<div class="product__media">
		<?php if ( $fire_loop_hooks ) { do_action( 'woocommerce_before_shop_loop_item_title' ); } ?>
		<a href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?> preview" loading="lazy" decoding="async" onload="this.classList.add('is-loaded')" onerror="this.onerror=null;this.src='<?php echo $placeholder_svg; // phpcs:ignore ?>';this.classList.add('is-loaded')">
		</a>
		<?php if ( ! empty( $badge ) && get_theme_mod( 'digistore_shop_badges', true ) ) : ?>
			<?php echo digistore_price_badge( $badge, $badge_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
		<?php if ( get_theme_mod( 'digistore_shop_wishlist', true ) ) : ?>
		<button type="button" class="icon-btn wish<?php echo $wish_on ? ' on' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Save %s to wishlist', 'digistore' ), $title ) ); ?>" data-wish="<?php echo esc_attr( $p_id ); ?>">
			<i class="fa-regular fa-heart"></i>
		</button>
		<?php endif; ?>
		<div class="product__actions">
			<?php if ( get_theme_mod( 'digistore_shop_quickview', true ) ) : ?>
			<button type="button" class="btn btn--white btn--xs" data-qv="<?php echo esc_attr( $p_id ); ?>">
				<i class="fa-regular fa-eye"></i> <?php esc_html_e( 'Quick view', 'digistore' ); ?>
			</button>
			<?php endif; ?>
			<a class="btn btn--dark btn--xs" href="<?php echo esc_url( $url ); ?>"><i class="fa-solid fa-arrow-right"></i> <?php esc_html_e( 'Details', 'digistore' ); ?></a>
		</div>
	</div>

	<div class="product__body">
		<p class="product__cat"><?php echo esc_html( $cat_label ); ?></p>
		<?php if ( $fire_loop_hooks ) { do_action( 'woocommerce_shop_loop_item_title' ); } ?>
		<h3 class="product__title">
			<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>
		<?php if ( $fire_loop_hooks ) { do_action( 'woocommerce_after_shop_loop_item_title' ); } ?>
		<?php if ( $desc ) : ?><p class="product__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		<div class="product__meta">
			<?php if ( $reviews > 0 && $rating > 0 ) : ?>
			<span class="stars">
				<?php echo digistore_rating_stars( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<b><?php echo esc_html( number_format( $rating, 1 ) ); ?></b><span class="muted">(<?php echo esc_html( number_format_i18n( $reviews ) ); ?>)</span>
			</span>
			<?php endif; ?>
			<?php if ( $sales > 0 ) : ?>
			<?php if ( $reviews > 0 && $rating > 0 ) : ?><span class="sep"></span><?php endif; ?>
			<span><i class="fa-solid fa-download"></i> <?php echo esc_html( number_format_i18n( $sales ) ); ?> <?php esc_html_e( 'sales', 'digistore' ); ?></span>
			<?php endif; ?>
			<?php if ( ! ( $reviews > 0 && $rating > 0 ) && ! ( $sales > 0 ) && $in_stock ) : ?>
			<span class="trust-new"><i class="fa-solid fa-bolt"></i> <?php esc_html_e( 'Instant delivery', 'digistore' ); ?></span>
			<?php endif; ?>
			<?php if ( ! $in_stock ) : ?>
			<span class="stat-pill pending"><?php esc_html_e( 'Out of stock', 'digistore' ); ?></span>
			<?php endif; ?>
		</div>
		<?php
		// Savings chip: real discount only.
		$save_pct = 0;
		if ( $wc_product && $wc_product->is_on_sale() ) {
			$wr = (float) $wc_product->get_regular_price();
			$wa = (float) $wc_product->get_price();
			if ( $wr > 0 && $wa < $wr ) {
				$save_pct = (int) round( ( 1 - $wa / $wr ) * 100 );
			}
		} elseif ( ! $wc_product && isset( $old_price, $price ) && $old_price > $price && $price > 0 ) {
			$save_pct = (int) round( ( 1 - $price / $old_price ) * 100 );
		}
		?>
		<div class="product__price">
			<div>
				<?php if ( $wc_product ) : ?>
					<span class="price__now"><?php echo wp_kses_post( $wc_product->get_price_html() ); ?></span>
				<?php else : ?>
					<span class="price__now"><?php echo esc_html( digistore_format_price( $price ) ); ?></span>
					<?php if ( ! empty( $old_price ) ) : ?>
						<span class="price__old"><?php echo esc_html( digistore_format_price( $old_price ) ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php if ( $save_pct > 0 ) : ?><span class="save-chip"><?php echo esc_html( sprintf( __( 'Save %d%%', 'digistore' ), $save_pct ) ); ?></span><?php endif; ?>
		</div>
		<div class="product__cta">
			<?php if ( $wc_product && 'simple' === $ptype && $wc_product->is_purchasable() && $wc_product->is_in_stock() ) : ?>
				<button type="button" class="btn btn--brand btn--block" data-add="<?php echo esc_attr( $p_id ); ?>" data-title="<?php echo esc_attr( $title ); ?>">
					<i class="fa-solid fa-cart-plus"></i> <span><?php esc_html_e( 'Add to cart', 'digistore' ); ?></span>
				</button>
			<?php elseif ( $wc_product && $wc_product->is_type( 'external' ) ) : ?>
				<a class="btn btn--brand btn--block" href="<?php echo esc_url( $wc_product->get_product_url() ?: $url ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> <?php echo esc_html( $wc_product->single_add_to_cart_text() ); ?></a>
			<?php elseif ( $wc_product && $wc_product->is_type( array( 'variable', 'grouped' ) ) ) : ?>
				<a class="btn btn--brand btn--block" href="<?php echo esc_url( $url ); ?>"><i class="fa-solid fa-list-check"></i> <?php esc_html_e( 'Select options', 'digistore' ); ?></a>
			<?php elseif ( $wc_product ) : ?>
				<a class="btn btn--ghost btn--block" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'View product', 'digistore' ); ?></a>
			<?php else : ?>
				<button type="button" class="btn btn--brand btn--block" data-add="<?php echo esc_attr( $p_id ); ?>" data-title="<?php echo esc_attr( $title ); ?>" data-price="<?php echo esc_attr( $price ); ?>" data-img="<?php echo esc_url( $img_url ); ?>" data-cat="<?php echo esc_attr( $cat_label ); ?>">
					<i class="fa-solid fa-cart-plus"></i> <span><?php esc_html_e( 'Add', 'digistore' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
		<?php if ( $fire_loop_hooks ) { do_action( 'woocommerce_after_shop_loop_item' ); } ?>
	</div>
</article>
<?php
if ( $fire_loop_hooks ) {
	digistore_wc_restore_loop_callbacks( $loop_callbacks );
}
?>
