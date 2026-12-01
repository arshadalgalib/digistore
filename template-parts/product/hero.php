<?php
/**
 * Template part: Single Product Hero & Sticky Buy Box (WooCommerce-native).
 *
 * Simple products keep the DigiStore buy-box form (with the full set of
 * add-to-cart hooks). Variable, grouped, external and extension product
 * types use WooCommerce's native `woocommerce_template_single_add_to_cart()`
 * so variations, grouped quantities, external URLs and third-party product
 * types keep their official behaviour.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
$is_wc   = function_exists( 'digistore_is_wc_product' ) ? digistore_is_wc_product( $post_id ) : false;
$product = ( $is_wc && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post_id ) : null;

/* ---------- Gallery images ---------- */
$shots = array();
if ( $product ) {
	$ids = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	foreach ( $ids as $att_id ) {
		$full  = wp_get_attachment_image_src( $att_id, 'digistore-hero' );
		$thumb = wp_get_attachment_image_src( $att_id, 'digistore-thumb' );
		if ( $full ) {
			$shots[] = array(
				'src'   => $full[0],
				'thumb' => $thumb ? $thumb[0] : $full[0],
				'alt'   => trim( wp_strip_all_tags( get_post_meta( $att_id, '_wp_attachment_image_alt', true ) ) ),
			);
		}
	}
} else {
	$feat = get_the_post_thumbnail_url( $post_id, 'digistore-hero' );
	if ( $feat ) {
		$shots[] = array( 'src' => $feat, 'thumb' => get_the_post_thumbnail_url( $post_id, 'digistore-thumb' ), 'alt' => '' );
	}
}
if ( empty( $shots ) ) {
	$fallback = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=1200&q=80&auto=format&fit=crop';
	$shots[]  = array( 'src' => $fallback, 'thumb' => $fallback, 'alt' => '' );
}
$shot_count = count( $shots );

/* ---------- Pricing ---------- */
$currency = function_exists( 'digistore_currency_symbol' ) ? digistore_currency_symbol() : '$';
$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
if ( $product ) {
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		$reg    = ! empty( $prices['regular_price'] ) ? (float) min( $prices['regular_price'] ) : 0;
		$now    = ! empty( $prices['price'] ) ? (float) min( $prices['price'] ) : $reg;
	} else {
		$now = (float) $product->get_price();
		$reg = (float) $product->get_regular_price();
		if ( ! $reg ) {
			$reg = $now;
		}
	}
	$on_sale = $product->is_on_sale();
	$sale_to = $product->get_date_on_sale_to();
	$sale_to = $sale_to ? $sale_to->getTimestamp() : 0;
	$sku     = $product->get_sku();
	$stock_html = wc_get_stock_html( $product );
} else {
	$legacy_price = get_post_meta( $post_id, '_product_price', true );
	$legacy_regular = get_post_meta( $post_id, '_product_old_price', true );
	$now     = '' !== (string) $legacy_price ? (float) $legacy_price : 0;
	$reg     = '' !== (string) $legacy_regular ? (float) $legacy_regular : $now;
	$on_sale = $reg > $now;
	$sale_to = 0;
	$sku     = '';
	$stock_html = '';
}
// Social proof: WooCommerce live data + per-product overrides from the
// Edit Product panel (see digistore_product_social()).
$social = function_exists( 'digistore_product_social' )
	? digistore_product_social( $post_id )
	: array( 'rating' => 0, 'rcount' => 0, 'sales' => 0 );
$rating = (float) $social['rating'];
$rcount = (int) $social['rcount'];
$sales  = (int) $social['sales'];
// "Updated" prefers the editable health date, falls back to modified date.
$updated_display = function_exists( 'digistore_product_updated' )
	? digistore_product_updated( $post_id, 'd M Y' )
	: get_the_modified_date( 'd M Y' );
$off_pct = ( $on_sale && $reg > $now && $reg > 0 ) ? (int) round( ( 1 - $now / $reg ) * 100 ) : 0;
$fmt = function( $n ) use ( $currency, $decimals ) {
	if ( function_exists( 'wc_price' ) ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $n ) ), ENT_QUOTES, 'UTF-8' );
	}
	return $currency . number_format( (float) $n, $decimals );
};

/* ---------- Meta / options ---------- */
$version_raw = function_exists( 'dsh_version' ) ? dsh_version( $post_id ) : (string) get_post_meta( $post_id, '_product_version', true );
$version_raw = trim( (string) $version_raw );
$version_raw = ltrim( $version_raw, 'vV' );
$version = $version_raw;
$demo_url = digistore_ppo( 'demo_url', get_post_meta( $post_id, '_product_demo_url', true ) ?: '', $post_id );
$addon_title = digistore_ppo( 'addon_title', __( 'Extend support to 12 months', 'digistore' ), $post_id );
$addon_price = digistore_ppo( 'addon_price', '', $post_id );
$addon_price = '' !== $addon_price ? (float) $addon_price : (float) get_theme_mod( 'digistore_sp_addon_price', 29 );
$addon_desc = digistore_ppo( 'addon_desc', __( 'Priority replies, installation help and future compatibility fixes.', 'digistore' ), $post_id );
$badge1 = digistore_ppo( 'badge1_text', __( 'Best seller', 'digistore' ), $post_id );
$badge1_type = digistore_ppo( 'badge1_type', 'hot', $post_id );
$badge2 = digistore_ppo( 'badge2_text', $off_pct ? '-' . $off_pct . '%' : '', $post_id );
$deal_ends = digistore_ppo( 'deal_ends', '', $post_id );
$deal_ts = $deal_ends ? strtotime( $deal_ends ) : $sale_to;
$deal_text = digistore_ppo( 'deal_text', __( 'Sale ends soon — price returns to regular', 'digistore' ), $post_id );

$terms = get_the_terms( $post_id, 'product_cat' );
$cat_label = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Digital Asset', 'digistore' );
$cat_link  = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? get_term_link( $terms[0] ) : '';

$show_hl = digistore_ppo_visible( 'highlights', $post_id );
$show_deal = digistore_ppo_visible( 'deal', $post_id ) && $deal_ts && $deal_ts > time();
$show_addon = digistore_ppo_visible( 'addon', $post_id ) && ( ! $product || $product->is_type( 'simple' ) );
$highlights = digistore_ppo( 'highlights', array(), $post_id );
if ( empty( $highlights ) ) {
	// Dynamic defaults from live product data (delivery type, support
	// status); override per product via the Highlights repeater.
	$highlights = function_exists( 'digistore_default_highlights' )
		? digistore_default_highlights( $post_id, $product )
		: array();
}
$hl_bg = array( 'var(--brand-50);color:var(--brand-600)', 'var(--mint-50);color:var(--mint-500)', 'var(--pink-50);color:var(--pink-500)', 'var(--amber-50);color:var(--amber-500)' );

$is_variable = $product && $product->is_type( 'variable' );
$is_grouped  = $product && $product->is_type( 'grouped' );
$purchasable = ! $product || $product->is_purchasable();
$in_stock    = ! $product || $product->is_in_stock();

/*
 * Native add-to-cart is required for every product type that is not a simple
 * product. That covers variable, grouped and external products as well as
 * subscription/bundle/custom types registered by extensions.
 */
$use_native_add_to_cart = $product && ! $product->is_type( 'simple' );
?>
<section class="phero" id="buy" data-id="<?php echo esc_attr( $post_id ); ?>" data-regular-price="<?php echo esc_attr( $now ); ?>" data-currency="<?php echo esc_attr( $currency ); ?>" data-decimals="<?php echo esc_attr( $decimals ); ?>"<?php echo $is_variable ? ' data-variable="1"' : ''; ?><?php echo $is_grouped ? ' data-grouped="1"' : ''; ?>>
	<?php
	/**
	 * Standard WooCommerce hook. Core gallery/sale-flash callbacks are
	 * detached in inc/woocommerce-bridge.php because the theme renders its
	 * own equivalents; extensions still receive the hook.
	 */
	do_action( 'woocommerce_before_single_product_summary' );
	?>
	<div class="wrap phero__in">

		<!-- LEFT: Gallery & Title & Highlights -->
		<div>
			<div class="gal">
				<div class="gal__stage">
					<img id="galMain" src="<?php echo esc_url( $shots[0]['src'] ); ?>" alt="<?php echo esc_attr( $shots[0]['alt'] ? $shots[0]['alt'] : get_the_title() ); ?>" onload="this.classList.add('is-loaded')">
					<?php if ( $badge1 || $badge2 ) : ?>
					<div class="gal__flags">
						<?php if ( $badge1 ) : ?><span class="flag flag--<?php echo esc_attr( in_array( $badge1_type, array( 'hot', 'sale', 'best', 'new' ), true ) ? $badge1_type : 'hot' ); ?>"><?php echo esc_html( $badge1 ); ?></span><?php endif; ?>
						<?php if ( $badge2 ) : ?><span class="flag flag--sale"><?php echo esc_html( $badge2 ); ?></span><?php endif; ?>
					</div>
					<?php endif; ?>
					<span class="gal__count"><span id="galIdx">1</span> / <?php echo esc_html( $shot_count ); ?></span>
					<?php if ( $shot_count > 1 ) : ?>
					<button type="button" class="icon-btn gal__arrow prev" id="galPrev" aria-label="<?php esc_attr_e( 'Previous image', 'digistore' ); ?>"><i class="fa-solid fa-chevron-left"></i></button>
					<button type="button" class="icon-btn gal__arrow next" id="galNext" aria-label="<?php esc_attr_e( 'Next image', 'digistore' ); ?>"><i class="fa-solid fa-chevron-right"></i></button>
					<?php endif; ?>
					<button type="button" class="icon-btn gal__zoom" id="galZoom" aria-label="<?php esc_attr_e( 'Enlarge image', 'digistore' ); ?>"><i class="fa-solid fa-expand"></i></button>
				</div>

				<?php if ( $shot_count > 1 ) : ?>
				<div class="gal__thumbs" id="galThumbs" role="tablist" aria-label="<?php esc_attr_e( 'Product screenshots', 'digistore' ); ?>">
					<?php foreach ( $shots as $i => $s ) : ?>
						<button type="button" class="thumb<?php echo 0 === $i ? ' active' : ''; ?>" role="tab" aria-current="<?php echo 0 === $i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Screenshot %d', 'digistore' ), $i + 1 ) ); ?>" data-img="<?php echo esc_url( $s['src'] ); ?>">
							<img src="<?php echo esc_url( $s['thumb'] ); ?>" alt="" loading="lazy" onload="this.classList.add('is-loaded')">
						</button>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>

				<?php
				// Standard gallery hook for zoom/video/360 extensions.
				do_action( 'woocommerce_product_thumbnails' );
				?>
			</div>

			<div class="ptitle">
				<span class="pcat"><i class="fa-brands fa-wordpress"></i>
					<?php if ( $cat_link && ! is_wp_error( $cat_link ) ) : ?>
						<a href="<?php echo esc_url( $cat_link ); ?>"><?php echo esc_html( $cat_label ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $cat_label ); ?>
					<?php endif; ?>
					<?php if ( $sku ) : ?><span class="muted"> · <?php esc_html_e( 'SKU:', 'digistore' ); ?> <?php echo esc_html( $sku ); ?></span><?php endif; ?>
				</span>
				<h1 class="phero__title"><?php echo esc_html( get_the_title() ); ?></h1>
				<div class="pmeta">
					<?php if ( $rcount > 0 ) : ?>
					<span class="stars"><?php echo digistore_rating_stars( $rating ); // phpcs:ignore ?><b><?php echo esc_html( number_format( $rating, 1 ) ); ?></b></span>
					<a href="#reviews"><?php echo esc_html( sprintf( _n( '%d review', '%d reviews', $rcount, 'digistore' ), $rcount ) ); ?></a>
					<?php else : ?>
					<a href="#reviews"><?php esc_html_e( 'No reviews yet', 'digistore' ); ?></a>
					<?php endif; ?>
					<?php if ( $sales > 0 ) : ?>
					<span class="sep"></span>
					<span><i class="fa-solid fa-download"></i> <b><?php echo esc_html( number_format_i18n( $sales ) ); ?></b> <?php esc_html_e( 'sales', 'digistore' ); ?></span>
					<?php endif; ?>
					<span class="sep"></span>
					<span><i class="fa-solid fa-clock-rotate-left"></i> <?php esc_html_e( 'Updated', 'digistore' ); ?> <b><?php echo esc_html( $updated_display ); ?></b></span>
					<?php if ( '' !== $version ) : ?>
					<span class="sep"></span>
					<span><i class="fa-solid fa-code-branch"></i> <b>v<?php echo esc_html( $version ); ?></b></span>
					<?php endif; ?>
				</div>
				<?php if ( $stock_html ) : ?>
					<div class="pstock" style="margin-top:10px"><?php echo wp_kses_post( $stock_html ); ?></div>
				<?php endif; ?>
			</div>

			<?php if ( $show_hl && ! empty( $highlights ) ) : ?>
			<div class="hl">
				<?php foreach ( array_slice( $highlights, 0, 4 ) as $i => $h ) : ?>
				<div class="hl__i rv" style="--d:<?php echo esc_attr( $i ); ?>">
					<i style="background:<?php echo esc_attr( isset( $hl_bg[ $i ] ) ? $hl_bg[ $i ] : $hl_bg[0] ); ?>" class="<?php echo esc_attr( ! empty( $h['icon'] ) ? $h['icon'] : 'fa-solid fa-bolt' ); ?>"></i>
					<div><small><?php echo esc_html( isset( $h['label'] ) ? $h['label'] : '' ); ?></small><b><?php echo esc_html( isset( $h['value'] ) ? $h['value'] : '' ); ?></b></div>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>

		<!-- RIGHT: Sticky Buy Box -->
		<aside class="buybox" id="buyBox" aria-label="<?php esc_attr_e( 'Purchase options', 'digistore' ); ?>"<?php echo get_theme_mod( 'digistore_sp_sticky_buybox', true ) ? '' : ' style="position:static"'; ?>>
			<?php if ( $use_native_add_to_cart ) : ?>

				<?php
				// Make sure WooCommerce's product template functions can see the
				// product even when this part is rendered outside the main loop.
				$GLOBALS['product'] = $product;
				?>
				<div class="buybox__top">
					<div class="pricerow">
						<span class="price-now" id="productPrice"><?php echo $product ? wp_kses_post( $product->get_price_html() ) : esc_html( $fmt( $now ) ); ?></span>
						<?php if ( $on_sale && $reg > $now && ! $is_variable ) : ?>
							<span class="price-off"><?php echo esc_html( sprintf( __( 'Save %d%%', 'digistore' ), $off_pct ) ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( $show_deal ) : ?>
					<div class="deal" data-deal-ends="<?php echo esc_attr( $deal_ts ); ?>">
						<i class="fa-solid fa-hourglass-half"></i>
						<p><?php echo esc_html( $deal_text ); ?> — <b id="cdH">00</b>h <b id="cdM">00</b>m <b id="cdS">00</b>s</p>
					</div>
					<?php endif; ?>
				</div>

				<?php
				/**
				 * Standard summary hook. The core title/rating/price/excerpt/
				 * add-to-cart callbacks are detached in
				 * inc/woocommerce-bridge.php because the theme renders them
				 * itself; extensions still receive the hook.
				 */
				do_action( 'woocommerce_single_product_summary' );
				?>
				<div class="buybox__act buybox__act--native">
					<?php woocommerce_template_single_add_to_cart(); ?>
				</div>

				<div class="mini-act">
					<?php if ( $demo_url ) : ?>
					<a href="<?php echo esc_url( $demo_url ); ?>" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">
						<i class="fa-solid fa-eye"></i> <?php esc_html_e( 'Live preview', 'digistore' ); ?>
					</a>
					<?php endif; ?>
					<button type="button" class="btn btn--ghost btn--sm" data-wish="<?php echo esc_attr( $post_id ); ?>">
						<i class="fa-regular fa-heart"></i> <?php esc_html_e( 'Save', 'digistore' ); ?>
					</button>
				</div>
				<?php
				// KB documentation buttons (visibility-aware, auto).
				if ( function_exists( 'dkb_product_buttons' ) && get_theme_mod( 'digistore_kb_sp_buttons', true ) ) {
					echo dkb_product_buttons( $post_id, 'theme' ); // phpcs:ignore
				}
				?>

			<?php else : ?>

				<?php
				/**
				 * Standard summary hook — fired OUTSIDE <form class="cart"> so
				 * extensions that render their own <form> (subscriptions, wishlists,
				 * quote forms) never produce invalid nested <form> elements.
				 */
				do_action( 'woocommerce_single_product_summary' );
				?>

				<?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>
				<form class="cart buybox-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', get_permalink() ) ); ?>" data-store="<?php echo $product ? 'wc' : 'local'; ?>">
					<div class="buybox__top">
						<div class="pricerow">
							<span class="price-now" id="productPrice"><?php echo esc_html( $fmt( $now ) ); ?></span>
							<?php if ( $on_sale && $reg > $now ) : ?>
								<span class="price-old" id="productOldPrice"><?php echo esc_html( $fmt( $reg ) ); ?></span>
								<span class="price-off"><?php echo esc_html( sprintf( __( 'Save %d%%', 'digistore' ), $off_pct ) ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( $show_deal ) : ?>
						<div class="deal" data-deal-ends="<?php echo esc_attr( $deal_ts ); ?>">
							<i class="fa-solid fa-hourglass-half"></i>
							<p><?php echo esc_html( $deal_text ); ?> — <b id="cdH">00</b>h <b id="cdM">00</b>m <b id="cdS">00</b>s</p>
						</div>
						<?php endif; ?>
					</div>

					<?php if ( $show_addon ) : ?>
					<label class="addon">
						<input type="checkbox" id="supAdd" name="digistore_support_addon" value="1" data-addon-price="<?php echo esc_attr( $addon_price ); ?>">
						<div>
							<h5><?php echo esc_html( $addon_title ); ?> <span style="font-family:'Plus Jakarta Sans';color:var(--text)">+<?php echo esc_html( $fmt( $addon_price ) ); ?></span></h5>
							<p><?php echo esc_html( $addon_desc ); ?></p>
						</div>
					</label>
					<?php endif; ?>

					<div class="buybox__act">
						<?php if ( $purchasable && $in_stock && ! $product ) : ?>
							<div class="qtyrow">
								<span><?php esc_html_e( 'Quantity', 'digistore' ); ?></span>
								<div class="qtybox">
									<button type="button" id="qMinus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'digistore' ); ?>"><i class="fa-solid fa-minus"></i></button>
									<b id="qVal">1</b>
									<button type="button" id="qPlus" aria-label="<?php esc_attr_e( 'Increase quantity', 'digistore' ); ?>"><i class="fa-solid fa-plus"></i></button>
								</div>
							</div>
						<?php elseif ( $product ) : ?>
							<div class="qtyrow">
								<span><?php esc_html_e( 'Quantity', 'digistore' ); ?></span>
								<?php
								do_action( 'woocommerce_before_add_to_cart_quantity' );
								woocommerce_quantity_input(
									array(
										'min_value'   => $product->get_min_purchase_quantity(),
										'max_value'   => $product->get_max_purchase_quantity(),
										'input_value' => isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : $product->get_min_purchase_quantity(), // phpcs:ignore WordPress.Security.NonceVerification.Missing
									),
									$product
								);
								do_action( 'woocommerce_after_add_to_cart_quantity' );
								?>
							</div>
						<?php endif; ?>

						<div class="total-line"><span><?php esc_html_e( 'Total', 'digistore' ); ?></span><strong id="grandTotal"><?php echo esc_html( $fmt( $now ) ); ?></strong></div>

						<?php if ( $purchasable && $in_stock ) : ?>
							<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
							<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $post_id ); ?>" class="btn btn--brand btn--block single_add_to_cart_button" id="btnProductAdd">
								<i class="fa-solid fa-cart-plus"></i> <?php echo esc_html( get_theme_mod( 'digistore_sp_add_label', __( 'Add to cart', 'digistore' ) ) ); ?>
							</button>
							<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $post_id ); ?>" class="btn btn--dark btn--block" id="btnBuyNow">
								<i class="fa-solid fa-bolt"></i> <?php echo esc_html( get_theme_mod( 'digistore_sp_buy_label', __( 'Buy now', 'digistore' ) ) ); ?>
							</button>
							<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
						<?php else : ?>
							<button type="button" class="btn btn--ghost btn--block" disabled><?php esc_html_e( 'Out of stock', 'digistore' ); ?></button>
						<?php endif; ?>

						<div class="mini-act">
							<?php if ( $demo_url ) : ?>
							<a href="<?php echo esc_url( $demo_url ); ?>" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">
								<i class="fa-solid fa-eye"></i> <?php esc_html_e( 'Live preview', 'digistore' ); ?>
							</a>
							<?php endif; ?>
							<button type="button" class="btn btn--ghost btn--sm" data-wish="<?php echo esc_attr( $post_id ); ?>">
								<i class="fa-regular fa-heart"></i> <?php esc_html_e( 'Save', 'digistore' ); ?>
							</button>
						</div>
						<?php
						// KB documentation buttons (visibility-aware, auto).
						if ( function_exists( 'dkb_product_buttons' ) && get_theme_mod( 'digistore_kb_sp_buttons', true ) ) {
							echo dkb_product_buttons( $post_id, 'theme' ); // phpcs:ignore
						}
						?>
					</div>
				</form>
				<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

			<?php endif; ?>

			<ul class="buybox__trust">
				<?php foreach ( preg_split( '/\r?\n/', (string) get_theme_mod( 'digistore_sp_trust', "Full documented source files (.zip)\nFree lifetime version updates\nQuality checked & code reviewed by DigiStore\nSecure payment via Stripe / PayPal" ) ) as $t ) :
					$t = trim( $t );
					if ( '' === $t ) {
						continue;
					}
					?>
					<li><i class="fa-solid fa-check"></i> <?php echo esc_html( $t ); ?></li>
				<?php endforeach; ?>
			</ul>

			<div class="buybox__help">
				<i class="fa-solid fa-comments" style="color:var(--brand-600)"></i>
				<?php esc_html_e( 'Questions before buying?', 'digistore' ); ?> <a href="#support"><?php esc_html_e( 'Message the author', 'digistore' ); ?></a>
			</div>
		</aside>

	</div>
</section>
