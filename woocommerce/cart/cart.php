<?php
/**
 * DigiStore — WooCommerce Cart override.
 * Modern card layout, auto-updating quantities, responsive.
 * Keeps all WooCommerce hooks, nonces and field names intact.
 *
 * @package DigiStore
 * @version 10.1.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

if ( WC()->cart->is_empty() ) :
	?>
	<div class="ds-cart-empty">
		<span class="ds-cart-empty__ico"><i class="fa-solid fa-bag-shopping"></i></span>
		<h2><?php esc_html_e( 'Your cart is empty', 'digistore' ); ?></h2>
		<p><?php esc_html_e( 'Looks like you have not added anything yet. Explore the marketplace to get started.', 'digistore' ); ?></p>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'product' ) ?: home_url( '/#products' ) ); ?>" class="btn btn--brand btn--lg">
			<?php esc_html_e( 'Browse products', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i>
		</a>
	</div>
	<?php
	do_action( 'woocommerce_cart_is_empty' );
	return;
endif;
?>

<div class="ds-cart" id="dsCart">
	<form class="woocommerce-cart-form ds-cart__form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
		<?php do_action( 'woocommerce_before_cart_table' ); ?>

		<div class="ds-cart__head" aria-hidden="true">
			<span><?php esc_html_e( 'Product', 'digistore' ); ?></span>
			<span><?php esc_html_e( 'Price', 'digistore' ); ?></span>
			<span><?php esc_html_e( 'Quantity', 'digistore' ); ?></span>
			<span><?php esc_html_e( 'Subtotal', 'digistore' ); ?></span>
		</div>

		<div class="ds-cart__items shop_table shop_table_responsive cart woocommerce-cart-form__contents">
			<?php do_action( 'woocommerce_before_cart_contents' ); ?>
			<?php
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
				if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
					$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
					$sold_indiv        = $_product->is_sold_individually();
					?>
					<div class="ds-cart__row woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
						<div class="ds-cart__remove product-remove">
							<?php
							echo apply_filters(
								'woocommerce_cart_item_remove_link',
								sprintf(
									'<a href="%s" class="ds-remove remove" aria-label="%s" data-product_id="%s" data-product_sku="%s"><i class="fa-solid fa-xmark"></i></a>',
									esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
									esc_attr( sprintf( __( 'Remove %s from cart', 'digistore' ), wp_strip_all_tags( $_product->get_name() ) ) ),
									esc_attr( $product_id ),
									esc_attr( $_product->get_sku() )
								),
								$cart_item_key
							);
							?>
						</div>
						<div class="ds-cart__media product-thumbnail">
							<?php
							$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'digistore-thumb' ), $cart_item, $cart_item_key );
							if ( $product_permalink ) {
								printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore
							} else {
								echo $thumbnail; // phpcs:ignore
							}
							?>
						</div>
						<div class="ds-cart__info product-name" data-title="<?php esc_attr_e( 'Product', 'digistore' ); ?>">
							<?php
							if ( $product_permalink ) {
								echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a class="ds-cart__name" href="%s">%s</a>', esc_url( $product_permalink ), $_product->get_name() ), $cart_item, $cart_item_key ) );
							} else {
								echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', '<span class="ds-cart__name">' . $_product->get_name() . '</span>', $cart_item, $cart_item_key ) );
							}
							do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );
							echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore
							if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
								echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'digistore' ) . '</p>', $product_id ) );
							}
							?>
						</div>
						<div class="ds-cart__price product-price" data-label="<?php esc_attr_e( 'Price', 'digistore' ); ?>" data-title="<?php esc_attr_e( 'Price', 'digistore' ); ?>">
							<?php echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ); // phpcs:ignore ?>
						</div>
						<div class="ds-cart__qty product-quantity" data-label="<?php esc_attr_e( 'Quantity', 'digistore' ); ?>" data-title="<?php esc_attr_e( 'Quantity', 'digistore' ); ?>">
							<?php if ( $sold_indiv ) : ?>
								<?php
								$product_quantity = sprintf( '1 <input type="hidden" name="cart[%s][qty]" value="1" />', esc_attr( $cart_item_key ) );
								echo '<span class="ds-sold-indiv">' . apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ) . '</span>'; // phpcs:ignore
								?>
							<?php else : ?>
							<div class="ds-stepper">
								<button type="button" class="ds-stepper__btn" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'digistore' ); ?>"><i class="fa-solid fa-minus"></i></button>
								<?php
								$min_quantity     = 0;
								$max_quantity     = $_product->get_max_purchase_quantity();
								$product_quantity = woocommerce_quantity_input(
									array(
										'input_name'   => "cart[{$cart_item_key}][qty]",
										'input_value'  => $cart_item['quantity'],
										'max_value'    => $max_quantity,
										'min_value'    => $min_quantity,
										'product_name' => $_product->get_name(),
									),
									$_product,
									false
								);
								echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // phpcs:ignore
								?>
								<button type="button" class="ds-stepper__btn" data-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'digistore' ); ?>"><i class="fa-solid fa-plus"></i></button>
							</div>
							<?php endif; ?>
						</div>
						<div class="ds-cart__sub product-subtotal" data-label="<?php esc_attr_e( 'Subtotal', 'digistore' ); ?>" data-title="<?php esc_attr_e( 'Subtotal', 'digistore' ); ?>">
							<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore ?>
						</div>
					</div>
					<?php
				}
			}
			?>
			<?php do_action( 'woocommerce_cart_contents' ); ?>
		</div>

		<div class="ds-cart__actions actions">
			<?php if ( wc_coupons_enabled() ) : ?>
				<div class="ds-coupon coupon">
					<label for="coupon_code" class="skip"><?php esc_html_e( 'Coupon code', 'digistore' ); ?></label>
					<input type="text" name="coupon_code" class="input input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Coupon code', 'digistore' ); ?>">
					<button type="submit" class="btn btn--brand button" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'digistore' ); ?>"><?php esc_html_e( 'Apply coupon', 'digistore' ); ?></button>
					<?php do_action( 'woocommerce_cart_coupon' ); ?>
				</div>
			<?php endif; ?>
			<button type="submit" class="btn btn--ghost ds-update-btn button" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'digistore' ); ?>"><?php esc_html_e( 'Update cart', 'digistore' ); ?></button>
			<?php do_action( 'woocommerce_cart_actions' ); ?>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</div>

		<?php do_action( 'woocommerce_after_cart_contents' ); ?>
		<?php do_action( 'woocommerce_after_cart_table' ); ?>
	</form>

	<div class="ds-cart__side">
		<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>
		<div class="cart-collaterals ds-totals-card">
			<?php
			// Prevent duplicate cross-sells inside the sidebar; themed cross-sells render below the cart grid.
			$removed_cross = remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
			do_action( 'woocommerce_cart_collaterals' );
			if ( $removed_cross ) {
				add_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
			}
			?>
		</div>
		<ul class="buybox__trust ds-cart__trust">
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Secure 256-bit encrypted checkout', 'digistore' ); ?></li>
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Instant access after payment', 'digistore' ); ?></li>
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( '30-day money-back guarantee', 'digistore' ); ?></li>
		</ul>
	</div>
</div>

<?php
// Cross-sells with theme cards.
$cross_sells = array_filter( array_map( 'absint', WC()->cart->get_cross_sells() ) );
if ( $cross_sells ) :
	$cq = new WP_Query( array(
		'post_type' => 'product',
		'posts_per_page' => 4,
		'post__in' => $cross_sells,
		'post_status' => 'publish',
		'no_found_rows' => true,
	) );
	if ( $cq->have_posts() ) :
		?>
		<section class="ds-cross">
			<h2><?php esc_html_e( 'You may also like', 'digistore' ); ?></h2>
			<div class="grid-p">
				<?php
				$i = 0;
				while ( $cq->have_posts() ) {
					$cq->the_post();
					get_template_part( 'template-parts/product/card', null, array( 'is_post' => true, 'index' => $i++ ) );
				}
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
	endif;
endif;

do_action( 'woocommerce_after_cart' );
