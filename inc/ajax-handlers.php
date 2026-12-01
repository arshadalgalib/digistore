<?php
/**
 * DigiStore — AJAX Endpoints
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX Quick View Handler (WooCommerce-aware).
 */
function digistore_ajax_quick_view() {
	check_ajax_referer( 'digistore_nonce', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => __( 'Invalid product ID.', 'digistore' ) ) );
	}

	$post = get_post( $product_id );
	if ( ! $post || 'product' !== $post->post_type ) {
		wp_send_json_error( array( 'message' => __( 'Product not found.', 'digistore' ) ) );
	}
	$can_read_product = 'publish' === $post->post_status || current_user_can( 'read_post', $product_id );
	if ( ! $can_read_product || ( function_exists( 'is_post_publicly_viewable' ) && ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $product_id ) ) || post_password_required( $post ) ) {
		wp_send_json_error( array( 'message' => __( 'Product not found.', 'digistore' ) ) );
	}

	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
	if ( $product && method_exists( $product, 'is_visible' ) && ! $product->is_visible() && ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Product not found.', 'digistore' ) ) );
	}

	if ( $product ) {
		$cat_label = __( 'Digital Asset', 'digistore' );
		$terms     = get_the_terms( $product_id, 'product_cat' );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$cat_label = $terms[0]->name;
		}
		$rating  = (float) $product->get_average_rating();
		$reviews = (int) $product->get_review_count();
		$sales   = (int) $product->get_total_sales();
		$img_id  = $product->get_image_id();
		$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : get_the_post_thumbnail_url( $product_id, 'large' );
		$desc    = wp_strip_all_tags( $product->get_short_description() ?: get_the_excerpt( $post ) );
		$in_stock = $product->is_in_stock();
		$ptype    = $product->get_type();

		ob_start();
		?>
		<div class="qv__img">
			<img src="<?php echo esc_url( $img_url ? $img_url : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800' ); ?>" alt="<?php echo esc_attr( get_the_title( $post ) ); ?>">
			<button type="button" class="icon-btn qv__x js-close" aria-label="<?php esc_attr_e( 'Close', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
		</div>
		<div class="qv__body">
			<p class="product__cat"><?php echo esc_html( $cat_label ); ?></p>
			<h3><?php echo esc_html( get_the_title( $post ) ); ?></h3>
			<div class="product__meta">
				<?php if ( $rating > 0 ) : ?>
				<span class="stars"><?php echo digistore_rating_stars( $rating ); // phpcs:ignore ?><b><?php echo esc_html( number_format( $rating, 1 ) ); ?></b><?php echo $reviews ? ' <span class="muted">(' . esc_html( number_format_i18n( $reviews ) ) . ')</span>' : ''; ?></span>
				<span class="sep"></span>
				<?php endif; ?>
				<span><i class="fa-solid fa-download"></i> <?php echo esc_html( number_format_i18n( $sales ) ); ?> <?php esc_html_e( 'sales', 'digistore' ); ?></span>
				<?php if ( ! $in_stock ) : ?><span class="sep"></span><span class="stat-pill pending"><?php esc_html_e( 'Out of stock', 'digistore' ); ?></span><?php endif; ?>
			</div>
			<?php if ( $desc ) : ?><p style="font-size:.92rem"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			<ul class="qv__list">
				<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Full source files & documentation', 'digistore' ); ?></li>
				<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Lifetime free updates', 'digistore' ); ?></li>
				<li><i class="fa-solid fa-check"></i> <?php esc_html_e( '6 months included support', 'digistore' ); ?></li>
				<li><i class="fa-solid fa-check"></i> <?php esc_html_e( '30-day money-back guarantee', 'digistore' ); ?></li>
			</ul>
			<div class="product__foot" style="border:0;padding-top:6px">
				<div><span class="price__wc"><?php echo wp_kses_post( $product->get_price_html() ); ?></span></div>
				<div style="display:flex;gap:8px">
					<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php esc_html_e( 'Full details', 'digistore' ); ?></a>
					<?php if ( 'simple' === $ptype && $product->is_purchasable() && $in_stock ) : ?>
						<button type="button" class="btn btn--brand btn--sm" data-add="<?php echo esc_attr( $product_id ); ?>" data-title="<?php echo esc_attr( get_the_title( $post ) ); ?>">
							<i class="fa-solid fa-cart-plus"></i> <?php esc_html_e( 'Add to cart', 'digistore' ); ?>
						</button>
					<?php elseif ( $product->is_type( 'external' ) ) : ?>
						<a class="btn btn--brand btn--sm" href="<?php echo esc_url( $product->get_product_url() ?: get_permalink( $post ) ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> <?php echo esc_html( $product->single_add_to_cart_text() ); ?></a>
					<?php else : ?>
						<a class="btn btn--brand btn--sm" href="<?php echo esc_url( get_permalink( $post ) ); ?>"><i class="fa-solid fa-list-check"></i> <?php esc_html_e( 'Select options', 'digistore' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
		$html = ob_get_clean();
		wp_send_json_success( array( 'html' => $html ) );
	}

	// Legacy fallback (non-WC product CPT).
	$price     = get_post_meta( $product_id, '_product_price', true );
	$old_price = get_post_meta( $product_id, '_product_old_price', true );
	$rating    = get_post_meta( $product_id, '_product_rating', true );
	$sales     = get_post_meta( $product_id, '_product_sales', true );
	$img_url   = get_the_post_thumbnail_url( $product_id, 'digistore-card' );

	$terms = get_the_terms( $product_id, 'product_cat' );
	$cat_label = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Digital Asset', 'digistore' );

	ob_start();
	?>
	<div class="qv__img">
		<img src="<?php echo esc_url( $img_url ? $img_url : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800' ); ?>" alt="<?php echo esc_attr( get_the_title( $post ) ); ?>">
		<button type="button" class="icon-btn qv__x js-close" aria-label="<?php esc_attr_e( 'Close', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
	</div>
	<div class="qv__body">
		<p class="product__cat"><?php echo esc_html( $cat_label ); ?></p>
		<h3><?php echo esc_html( get_the_title( $post ) ); ?></h3>
		<div class="product__meta">
			<span class="stars"><?php echo $rating ? digistore_rating_stars( $rating ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><b><?php echo esc_html( number_format( floatval( $rating ), 1 ) ); ?></b></span>
			<span class="sep"></span>
			<span><i class="fa-solid fa-download"></i> <?php echo esc_html( number_format( intval( $sales ) ) ); ?> <?php esc_html_e( 'sales', 'digistore' ); ?></span>
		</div>
		<p style="font-size:.92rem"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $post ) ) ); ?></p>
		<ul class="qv__list">
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Full source files & documentation', 'digistore' ); ?></li>
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Lifetime free updates', 'digistore' ); ?></li>
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( '6 months included support', 'digistore' ); ?></li>
			<li><i class="fa-solid fa-check"></i> <?php esc_html_e( '30-day money-back guarantee', 'digistore' ); ?></li>
		</ul>
		<div class="product__foot" style="border:0;padding-top:6px">
			<div>
				<span class="price__now"><?php echo '' !== (string) $price ? esc_html( digistore_format_price( $price ) ) : ''; ?></span>
				<?php if ( $old_price ) : ?>
					<span class="price__old"><?php echo esc_html( digistore_format_price( $old_price ) ); ?></span>
				<?php endif; ?>
			</div>
			<button type="button" class="btn btn--brand" data-add="<?php echo esc_attr( $product_id ); ?>" data-title="<?php echo esc_attr( get_the_title( $post ) ); ?>" data-price="<?php echo esc_attr( $price ); ?>">
				<i class="fa-solid fa-cart-plus"></i> <?php esc_html_e( 'Add to cart', 'digistore' ); ?>
			</button>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_digistore_quick_view', 'digistore_ajax_quick_view' );
add_action( 'wp_ajax_nopriv_digistore_quick_view', 'digistore_ajax_quick_view' );

/**
 * AJAX Newsletter Subscription.
 */
function digistore_ajax_subscribe() {
	check_ajax_referer( 'digistore_nonce', 'nonce' );

	$email = isset( $_POST['email'] ) && is_scalar( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'digistore' ) ) );
	}

	// Persist subscriber email (deduplicated) and fire extensible hook for ESP/CRM integrations.
	$subs = get_option( 'digistore_newsletter_subscribers', array() );
	if ( ! is_array( $subs ) ) {
		$subs = array();
	}
	$key = strtolower( $email );
	if ( ! isset( $subs[ $key ] ) ) {
		$subs[ $key ] = current_time( 'mysql', true );
		if ( count( $subs ) > 5000 ) {
			$subs = array_slice( $subs, -5000, null, true );
		}
		update_option( 'digistore_newsletter_subscribers', $subs, false );
	}
	do_action( 'digistore_newsletter_subscribed', $email );

	wp_send_json_success( array( 'message' => __( 'Thank you for subscribing! Check your inbox soon.', 'digistore' ) ) );
}
add_action( 'wp_ajax_digistore_subscribe', 'digistore_ajax_subscribe' );
add_action( 'wp_ajax_nopriv_digistore_subscribe', 'digistore_ajax_subscribe' );

/* ------------------------------------------------------------------ */
/* My Account: login guard + helpers                                   */
/* ------------------------------------------------------------------ */

function digistore_acc_user() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please sign in first.', 'digistore' ) ), 401 );
	}
	return get_current_user_id();
}

function digistore_acc_check() {
	check_ajax_referer( 'digistore_account', 'nonce' );
	return digistore_acc_user();
}

/* Wishlist: sync browser list to profile. */
function digistore_ajax_wishlist_sync() {
	$raw_nonce = isset( $_POST['nonce'] ) && is_scalar( $_POST['nonce'] ) ? wp_unslash( $_POST['nonce'] ) : '';
	if ( ! wp_verify_nonce( $raw_nonce, 'digistore_account' ) && ! wp_verify_nonce( $raw_nonce, 'digistore_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
	$uid = digistore_acc_user();
	$ids = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array();
	$ids = digistore_wishlist_save( $uid, $ids );
	if ( function_exists( 'dsw_merge_flat' ) ) {
		dsw_merge_flat( $uid );
	}
	wp_send_json_success( array( 'count' => count( $ids ), 'ids' => $ids ) );
}
add_action( 'wp_ajax_digistore_wishlist_sync', 'digistore_ajax_wishlist_sync' );

/* Wishlist: render product cards for IDs. */
function digistore_wishlist_card_html( $pid, $readonly = false ) {
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
	$title = get_the_title( $pid );
	$url = get_permalink( $pid );
	$img = get_the_post_thumbnail_url( $pid, 'medium' );
	if ( ! $img ) {
		$img = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&q=80&auto=format&fit=crop';
	}
	$terms = get_the_terms( $pid, 'product_cat' );
	$cat = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Digital Asset', 'digistore' );
	$price = $product ? $product->get_price_html() : '';
	ob_start();
	?>
	<div class="wcard" data-pid="<?php echo esc_attr( $pid ); ?>">
		<div class="wcard__img">
			<a href="<?php echo esc_url( $url ); ?>"><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy"></a>
			<?php if ( ! $readonly ) : ?>
			<button type="button" class="icon-btn wcard__rm" data-wish-del="<?php echo esc_attr( $pid ); ?>" aria-label="<?php esc_attr_e( 'Remove from wishlist', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
			<?php endif; ?>
		</div>
		<div class="wcard__bd">
			<p class="wcard__cat"><?php echo esc_html( $cat ); ?></p>
			<h4><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h4>
			<div class="wcard__ft">
				<span class="wcard__price"><?php echo wp_kses_post( $price ); ?></span>
				<?php if ( $product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
					<button type="button" class="btn btn--brand btn--xs" data-add="<?php echo esc_attr( $pid ); ?>" data-title="<?php echo esc_attr( $title ); ?>"><i class="fa-solid fa-cart-plus"></i> <?php esc_html_e( 'Add to cart', 'digistore' ); ?></button>
				<?php else : ?>
					<a href="<?php echo esc_url( $url ); ?>" class="btn btn--ghost btn--xs"><?php esc_html_e( 'View', 'digistore' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function digistore_ajax_wishlist_get() {
	$uid = digistore_acc_check();
	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	$ids = array_values( array_unique( array_merge( digistore_wishlist_ids( $uid ), array_filter( $ids ) ) ) );
	$html = '';
	foreach ( $ids as $pid ) {
		if ( 'product' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
			$html .= digistore_wishlist_card_html( $pid );
		}
	}
	wp_send_json_success( array( 'html' => $html, 'count' => count( $ids ), 'ids' => $ids ) );
}
add_action( 'wp_ajax_digistore_wishlist_get', 'digistore_ajax_wishlist_get' );

/* Profile save. */
function digistore_ajax_profile() {
	$uid = digistore_acc_check();
	$data = array( 'ID' => $uid );
	foreach ( array( 'first_name' => 'first_name', 'last_name' => 'last_name', 'display_name' => 'display_name', 'phone' => 'billing_phone' ) as $post => $field ) {
		if ( isset( $_POST[ $post ] ) && is_scalar( $_POST[ $post ] ) ) {
			$v = sanitize_text_field( wp_unslash( $_POST[ $post ] ) );
			if ( 'display_name' === $field ) {
				$data['display_name'] = $v;
			} elseif ( 'billing_phone' === $field ) {
				update_user_meta( $uid, 'billing_phone', $v );
			} else {
				$data[ $field ] = $v;
			}
		}
	}
	if ( isset( $_POST['email'] ) && is_scalar( $_POST['email'] ) ) {
		$email = sanitize_email( wp_unslash( $_POST['email'] ) );
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid email address.', 'digistore' ) ) );
		}
		$data['user_email'] = $email;
	}
	if ( isset( $_POST['bio'] ) && is_scalar( $_POST['bio'] ) ) {
		$data['description'] = sanitize_textarea_field( wp_unslash( $_POST['bio'] ) );
	}
	$r = wp_update_user( $data );
	if ( is_wp_error( $r ) ) {
		wp_send_json_error( array( 'message' => $r->get_error_message() ) );
	}
	wp_send_json_success( array( 'message' => __( 'Profile updated successfully.', 'digistore' ) ) );
}
add_action( 'wp_ajax_digistore_profile', 'digistore_ajax_profile' );

/* Password change. */
function digistore_ajax_password() {
	$uid = digistore_acc_check();
	$user = get_user_by( 'id', $uid );
	$cur = isset( $_POST['current'] ) && is_scalar( $_POST['current'] ) ? (string) wp_unslash( $_POST['current'] ) : '';
	$new = isset( $_POST['new'] ) && is_scalar( $_POST['new'] ) ? (string) wp_unslash( $_POST['new'] ) : '';
	if ( ! $user || ! wp_check_password( $cur, $user->user_pass, $uid ) ) {
		wp_send_json_error( array( 'message' => __( 'Current password is incorrect.', 'digistore' ) ) );
	}
	if ( strlen( $new ) < 8 ) {
		wp_send_json_error( array( 'message' => __( 'New password must be at least 8 characters.', 'digistore' ) ) );
	}
	wp_set_password( $new, $uid );
	wp_set_current_user( $uid );
	// Sync the new session cookie into $_COOKIE so freshly minted nonces match the rotated session token.
	$sync_cookie = static function( $logged_in_cookie ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $logged_in_cookie;
	};
	add_action( 'set_logged_in_cookie', $sync_cookie, 10, 1 );
	wp_set_auth_cookie( $uid, true );
	remove_action( 'set_logged_in_cookie', $sync_cookie, 10 );

	wp_send_json_success(
		array(
			'message'    => __( 'Password updated successfully.', 'digistore' ),
			'nonce'      => wp_create_nonce( 'digistore_account' ),
			'main_nonce' => wp_create_nonce( 'digistore_nonce' ),
		)
	);
}
add_action( 'wp_ajax_digistore_password', 'digistore_ajax_password' );

/* Avatar upload (media library attachment OR direct customer image upload). */
function digistore_ajax_avatar() {
	$uid      = digistore_acc_check();
	$max_size = absint( apply_filters( 'digistore_avatar_max_file_size', 2 * 1024 * 1024 ) );

	// Direct file upload path (works for WooCommerce customers without upload_files capability).
	if ( ! empty( $_FILES['avatar_file'] ) && ! empty( $_FILES['avatar_file']['tmp_name'] ) ) {
		$file = $_FILES['avatar_file'];
		if ( ! is_uploaded_file( $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			wp_send_json_error( array( 'message' => __( 'File upload failed.', 'digistore' ) ) );
		}
		if ( (int) ( $file['size'] ?? 0 ) <= 0 || ( $max_size && (int) $file['size'] > $max_size ) ) {
			wp_send_json_error( array( 'message' => __( 'Image must be 2 MB or smaller.', 'digistore' ) ) );
		}
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
		);
		$orig  = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $orig, $allowed_mimes );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Accepted formats: JPG, PNG, GIF, or WebP.', 'digistore' ) ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);
		if ( isset( $uploaded['error'] ) || empty( $uploaded['file'] ) ) {
			wp_send_json_error( array( 'message' => ! empty( $uploaded['error'] ) ? $uploaded['error'] : __( 'Could not save photo.', 'digistore' ) ) );
		}
		$att_id = wp_insert_attachment(
			array(
				'post_mime_type' => $uploaded['type'],
				'post_title'     => sanitize_text_field( pathinfo( $uploaded['file'], PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_author'    => $uid,
			),
			$uploaded['file']
		);
		if ( is_wp_error( $att_id ) || ! $att_id ) {
			@unlink( $uploaded['file'] );
			wp_send_json_error( array( 'message' => __( 'Could not attach profile photo.', 'digistore' ) ) );
		}
		$meta = wp_generate_attachment_metadata( $att_id, $uploaded['file'] );
		if ( ! is_wp_error( $meta ) && is_array( $meta ) ) {
			wp_update_attachment_metadata( $att_id, $meta );
		}
		update_user_meta( $uid, 'digistore_avatar', (int) $att_id );
		wp_send_json_success( array( 'url' => wp_get_attachment_image_url( $att_id, 'thumbnail' ) ?: $uploaded['url'] ) );
	}

	$att = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
	if ( $att && wp_attachment_is_image( $att ) ) {
		$attachment = get_post( $att );
		$allowed = $attachment && ( (int) $attachment->post_author === (int) $uid || current_user_can( 'edit_post', $att ) );
		$path = get_attached_file( $att );
		if ( $allowed && $path && is_readable( $path ) && ( ! $max_size || filesize( $path ) <= $max_size ) ) {
			update_user_meta( $uid, 'digistore_avatar', $att );
			wp_send_json_success( array( 'url' => wp_get_attachment_image_url( $att, 'thumbnail' ) ) );
		}
	}
	delete_user_meta( $uid, 'digistore_avatar' );
	wp_send_json_success( array( 'url' => '' ) );
}
add_action( 'wp_ajax_digistore_avatar', 'digistore_ajax_avatar' );

/* Billing / shipping addresses via WC customer (keeps extensions in sync). */
function digistore_ajax_addresses() {
	$uid = digistore_acc_check();
	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( array( 'message' => __( 'WooCommerce unavailable.', 'digistore' ) ) );
	}
	$customer = new WC_Customer( $uid );
	foreach ( array( 'billing', 'shipping' ) as $type ) {
		foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone', 'email' ) as $f ) {
			$k = $type . '_' . $f;
			if ( isset( $_POST[ $k ] ) && is_scalar( $_POST[ $k ] ) ) {
				$setter = 'set_' . $k;
				if ( is_callable( array( $customer, $setter ) ) ) {
					$customer->$setter( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) );
				}
			}
		}
	}
	$customer->save();
	wp_send_json_success( array( 'message' => __( 'Addresses saved.', 'digistore' ) ) );
}
add_action( 'wp_ajax_digistore_addresses', 'digistore_ajax_addresses' );

/* Notification preferences (kept in sync with Notification Center prefs). */
function digistore_ajax_notifs() {
	$uid = digistore_acc_check();
	$prefs = digistore_notif_defaults();
	foreach ( $prefs as $k => $v ) {
		$prefs[ $k ] = ! empty( $_POST[ $k ] ) ? 1 : 0;
	}
	update_user_meta( $uid, 'digistore_notifs', $prefs );
	if ( function_exists( 'dsn_get_prefs' ) && function_exists( 'dsn_save_prefs' ) ) {
		$dsn_p = dsn_get_prefs( $uid );
		$map   = array(
			'order'   => 'orders',
			'updates' => 'updates',
			'replies' => 'tickets',
			'promo'   => 'marketing',
			'drops'   => 'wishlist',
		);
		foreach ( $map as $acc_key => $dsn_key ) {
			if ( isset( $prefs[ $acc_key ] ) ) {
				$dsn_p[ $dsn_key ] = (bool) $prefs[ $acc_key ];
			}
		}
		dsn_save_prefs( $uid, $dsn_p );
	}
	wp_send_json_success( array( 'message' => __( 'Preferences saved.', 'digistore' ) ) );
}
add_action( 'wp_ajax_digistore_notifs', 'digistore_ajax_notifs' );

/* Revoke sessions (correctly handles hashed verifier keys from WP_Session_Tokens::get_all()). */
function digistore_ajax_sessions() {
	$uid      = digistore_acc_check();
	$verifier = isset( $_POST['token'] ) && is_scalar( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$sessions = WP_Session_Tokens::get_instance( $uid );
	$cur_tok  = wp_get_session_token();
	$cur_ver  = '' !== $cur_tok ? ( function_exists( 'hash' ) ? hash( 'sha256', $cur_tok ) : sha1( $cur_tok ) ) : '';

	if ( 'all' === $verifier ) {
		$sessions->destroy_all_except( $cur_tok );
		wp_send_json_success( array( 'message' => __( 'All other sessions revoked.', 'digistore' ) ) );
	}
	if ( '' === $verifier ) {
		wp_send_json_error( array( 'message' => __( 'Invalid session.', 'digistore' ) ) );
	}
	if ( '' !== $cur_ver && hash_equals( $cur_ver, $verifier ) ) {
		wp_send_json_error( array( 'message' => __( 'Use Sign out to end your current session.', 'digistore' ) ) );
	}
	$raw_meta = get_user_meta( $uid, 'session_tokens', true );
	if ( is_array( $raw_meta ) && isset( $raw_meta[ $verifier ] ) ) {
		unset( $raw_meta[ $verifier ] );
		update_user_meta( $uid, 'session_tokens', $raw_meta );
		wp_send_json_success( array( 'message' => __( 'Session revoked.', 'digistore' ) ) );
	}
	// Fallback if a raw session token was passed.
	$sessions->destroy( $verifier );
	wp_send_json_success( array( 'message' => __( 'Session revoked.', 'digistore' ) ) );
}
add_action( 'wp_ajax_digistore_sessions', 'digistore_ajax_sessions' );

/* Delete account (double-confirmed client-side, blocked for privileged admins, reassigns posts, cleans custom tables). */
function digistore_ajax_delete_account() {
	global $wpdb;
	$uid = digistore_acc_check();
	if ( user_can( $uid, 'manage_options' ) || user_can( $uid, 'manage_woocommerce' ) || is_super_admin( $uid ) ) {
		wp_send_json_error( array( 'message' => __( 'Administrator and Shop Manager accounts cannot be self-deleted from the storefront. Use the WordPress Users screen instead.', 'digistore' ) ), 403 );
	}
	if ( ! isset( $_POST['confirm'] ) || 'DELETE' !== $_POST['confirm'] ) {
		wp_send_json_error( array( 'message' => __( 'Confirmation missing.', 'digistore' ) ) );
	}
	$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
	$user = get_userdata( $uid );
	if ( ! $user || ! wp_check_password( $password, $user->user_pass, $uid ) ) {
		wp_send_json_error( array( 'message' => __( 'Current password is incorrect.', 'digistore' ) ) );
	}
	// Remove or anonymize the user's records across theme custom tables.
	if ( function_exists( 'dsp_delete_user_data' ) ) {
		dsp_delete_user_data( $uid );
	}
	if ( function_exists( 'dsn_delete_user_data' ) ) {
		dsn_delete_user_data( $uid );
	}
	if ( function_exists( 'dsw_table' ) ) {
		$lists_t = dsw_table( 'lists' );
		$items_t = dsw_table( 'items' );
		$lids    = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$lists_t} WHERE user_id = %d", $uid ) );
		if ( $lids ) {
			$in = implode( ',', array_map( 'absint', $lids ) );
			$wpdb->query( "DELETE FROM {$items_t} WHERE list_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$wpdb->delete( $lists_t, array( 'user_id' => $uid ), array( '%d' ) );
	}
	if ( function_exists( 'dsd_table' ) ) {
		$wpdb->update( dsd_table(), array( 'customer_id' => 0, 'ip_address' => '', 'user_agent' => '' ), array( 'customer_id' => $uid ), array( '%d', '%s', '%s' ), array( '%d' ) );
	}
	// Reassign any authored posts to a site administrator so content is never accidentally destroyed.
	$admins   = get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => 1, 'exclude' => array( $uid ) ) );
	$reassign = ! empty( $admins ) ? (int) $admins[0] : null;
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$deleted = wp_delete_user( $uid, $reassign );
	if ( is_wp_error( $deleted ) || ! $deleted ) {
		wp_send_json_error( array( 'message' => __( 'The account could not be deleted. Please try again.', 'digistore' ) ) );
	}
	wp_logout();
	wp_send_json_success( array( 'redirect' => home_url( '/' ) ) );
}
add_action( 'wp_ajax_digistore_delete_account', 'digistore_ajax_delete_account' );

/* ------------------------------------------------------------------ */
/* Shop archive: real WooCommerce AJAX query (filters/sort/pagination). */
/* ------------------------------------------------------------------ */

function digistore_ajax_shop_query() {
	check_ajax_referer( 'digistore_nonce', 'nonce' );

	$raw = array();
	if ( isset( $_POST['state'] ) ) {
		$decoded = json_decode( wp_unslash( $_POST['state'] ), true );
		if ( is_array( $decoded ) ) {
			$raw = $decoded;
		}
	}
	// Normalize JS state keys to PHP parser keys.
	$norm = array(
		's'         => isset( $raw['q'] ) ? $raw['q'] : '',
		'cat'       => isset( $raw['cats'] ) ? $raw['cats'] : '',
		'tags'      => isset( $raw['tags'] ) ? $raw['tags'] : '',
		'min_price' => isset( $raw['min'] ) ? $raw['min'] : '',
		'max_price' => isset( $raw['max'] ) ? $raw['max'] : '',
		'rating'    => isset( $raw['ratings'] ) ? $raw['ratings'] : '',
		'stock'     => isset( $raw['stock'] ) ? $raw['stock'] : '',
		'onsale'    => ! empty( $raw['sale'] ) ? '1' : '',
		'orderby'   => isset( $raw['orderby'] ) ? $raw['orderby'] : 'default',
		'paged'     => isset( $raw['paged'] ) ? $raw['paged'] : 1,
		'perpage'   => isset( $raw['perpage'] ) ? $raw['perpage'] : 0,
		'view'      => isset( $raw['view'] ) ? $raw['view'] : 'grid',
	);
	if ( isset( $raw['attrs'] ) && is_array( $raw['attrs'] ) ) {
		foreach ( $raw['attrs'] as $tax => $terms ) {
			if ( 0 === strpos( (string) $tax, 'pa_' ) && taxonomy_exists( $tax ) ) {
				$norm[ $tax ] = $terms;
			}
		}
	}

	$state   = digistore_shop_parse_state( $norm );
	$perpage = absint( get_theme_mod( 'digistore_shop_perpage', 12 ) );
	$perpage = $perpage > 0 ? min( 48, $perpage ) : 12;
	if ( $state['perpage'] > 0 ) {
		$perpage = min( 48, $state['perpage'] );
	}
	$query = digistore_shop_query( $state, $perpage );

	$ppp   = (int) $query->get( 'posts_per_page' );
	$paged = max( 1, (int) $query->get( 'paged' ) );
	$total = (int) $query->found_posts;
	$start = $total ? ( $paged - 1 ) * $ppp + 1 : 0;
	$end   = min( $total, $paged * $ppp );

	$count_html = sprintf(
		/* translators: 1: range start-end, 2: total */
		__( 'Showing <b>%1$s</b> of <b>%2$s</b> products', 'digistore' ),
		$total ? ( number_format_i18n( $start ) . '–' . number_format_i18n( $end ) ) : '0',
		number_format_i18n( $total )
	);

	wp_send_json_success(
		array(
			'html'      => digistore_shop_cards_html( $query ),
			'pager'     => digistore_shop_pager_html( $query, $state ),
			'total'     => $total,
			'pages'     => max( 1, (int) $query->max_num_pages ),
			'paged'     => $paged,
			'countHtml' => $count_html,
		)
	);
}
add_action( 'wp_ajax_digistore_shop_query', 'digistore_ajax_shop_query' );
add_action( 'wp_ajax_nopriv_digistore_shop_query', 'digistore_ajax_shop_query' );
