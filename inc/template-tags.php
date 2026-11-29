<?php
/**
 * DigiStore — Custom Template Tags & Helpers
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_posted_on' ) ) :
	/**
	 * Prints HTML with meta information for the current post-date/time.
	 */
	function digistore_posted_on() {
		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
		}

		$time_string = sprintf(
			$time_string,
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_html( get_the_date() ),
			esc_attr( get_the_modified_date( DATE_W3C ) ),
			esc_html( get_the_modified_date() )
		);

		echo '<span class="posted-on"><i class="fa-regular fa-calendar"></i> ' . $time_string . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
endif;

if ( ! function_exists( 'digistore_posted_by' ) ) :
	/**
	 * Prints HTML with meta information for the current author.
	 */
	function digistore_posted_by() {
		$byline = sprintf(
			/* translators: %s: post author. */
			esc_html_x( 'by %s', 'post author', 'digistore' ),
			'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
		);

		echo '<span class="byline"><i class="fa-regular fa-user"></i> ' . $byline . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
endif;

if ( ! function_exists( 'digistore_entry_footer' ) ) :
	/**
	 * Prints HTML with meta information for categories, tags, and comments.
	 */
	function digistore_entry_footer() {
		if ( 'post' === get_post_type() ) {
			$categories_list = get_the_category_list( esc_html__( ', ', 'digistore' ) );
			if ( $categories_list ) {
				printf( '<span class="cat-links"><i class="fa-solid fa-folder-open"></i> ' . esc_html__( 'Posted in %1$s', 'digistore' ) . '</span>', $categories_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			$tags_list = get_the_tag_list( '', esc_html_x( ', ', 'list item separator', 'digistore' ) );
			if ( $tags_list ) {
				printf( '<span class="tags-links"><i class="fa-solid fa-tags"></i> ' . esc_html__( 'Tagged %1$s', 'digistore' ) . '</span>', $tags_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		edit_post_link(
			sprintf(
				wp_kses(
					/* translators: %s: Name of current post. Only visible to screen readers */
					__( 'Edit <span class="screen-reader-text">%s</span>', 'digistore' ),
					array( 'span' => array( 'class' => array() ) )
				),
				wp_kses_post( get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
	}
endif;

if ( ! function_exists( 'digistore_post_thumbnail' ) ) :
	/**
	 * Displays an optional post thumbnail.
	 */
	function digistore_post_thumbnail( $size = 'digistore-card' ) {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) :
			?>
			<div class="post-thumbnail">
				<?php the_post_thumbnail( 'full', array( 'class' => 'img-responsive' ) ); ?>
			</div>
		<?php else : ?>
			<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php
				the_post_thumbnail(
					$size,
					array(
						'alt' => the_title_attribute( array( 'echo' => false ) ),
					)
				);
				?>
			</a>
			<?php
		endif;
	}
endif;

/**
 * Render 5-star rating HTML.
 */
function digistore_rating_stars( $rating = 5.0 ) {
	$rating = floatval( $rating );
	$full   = floor( $rating );
	$half   = ( $rating - $full ) >= 0.3 ? 1 : 0;
	$empty  = 5 - $full - $half;

	$html = '';
	for ( $i = 0; $i < $full; $i++ ) {
		$html .= '<i class="fa-solid fa-star"></i>';
	}
	if ( $half ) {
		$html .= '<i class="fa-solid fa-star-half-stroke"></i>';
	}
	for ( $i = 0; $i < $empty; $i++ ) {
		$html .= '<i class="fa-regular fa-star"></i>';
	}
	return $html;
}

/**
 * Product social proof (rating / reviews / sales) with per-product overrides.
 *
 * Source of truth: WooCommerce live data. The Edit Product panel
 * (DigiStore → Product Page Options → Hero social proof) can override
 * each number; empty override = automatic from WooCommerce.
 *
 * @return array { rating: float 0-5, rcount: int, sales: int }
 */
function digistore_product_social( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : (int) get_the_ID();
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
	if ( $product ) {
		$rating = (float) $product->get_average_rating();
		$rcount = (int) $product->get_review_count();
		$sales  = (int) $product->get_total_sales();
	} else {
		$rating = (float) get_post_meta( $post_id, '_product_rating', true );
		$rcount = (int) get_post_meta( $post_id, '_dsp_reviews', true );
		$sales  = (int) get_post_meta( $post_id, '_product_sales', true );
	}
	if ( function_exists( 'digistore_ppo' ) ) {
		$ro = digistore_ppo( 'rating', '', $post_id );
		$co = digistore_ppo( 'reviews', '', $post_id );
		$so = digistore_ppo( 'sales', '', $post_id );
		if ( '' !== $ro ) {
			$rating = max( 0, min( 5, (float) $ro ) );
		}
		if ( '' !== $co ) {
			$rcount = max( 0, absint( $co ) );
		}
		if ( '' !== $so ) {
			$sales = max( 0, absint( $so ) );
		}
	}
	return array( 'rating' => $rating, 'rcount' => $rcount, 'sales' => $sales );
}

/**
 * Product "Updated" date.
 *
 * Source of truth: the Edit Product panel (Product health details →
 * Last updated). Falls back to the post modified date when empty.
 */
function digistore_product_updated( $post_id = 0, $format = 'd M Y' ) {
	$post_id = $post_id ? absint( $post_id ) : (int) get_the_ID();
	$health_date = get_post_meta( $post_id, '_dsp_health_last_updated', true );
	if ( '' !== $health_date && false !== strtotime( $health_date ) ) {
		return date_i18n( $format, strtotime( $health_date ) );
	}
	return get_the_modified_date( $format, $post_id );
}

/**
 * Dynamic default highlights strip.
 *
 * Used only when the product has no custom Highlights rows in the Edit
 * Product panel. Values derive from live product data:
 * delivery (downloadable/virtual → instant, physical → fast),
 * support (from health support status), updates + guarantee (policy).
 */
function digistore_default_highlights( $post_id = 0, $product = null ) {
	$post_id = $post_id ? absint( $post_id ) : (int) get_the_ID();
	if ( null === $product && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $post_id );
	}
	$is_digital = true;
	if ( $product && method_exists( $product, 'is_downloadable' ) ) {
		$is_digital = $product->is_downloadable() || $product->is_virtual();
	}

	$support_status = (string) get_post_meta( $post_id, '_dsp_health_support_status', true );
	if ( 'ended' === $support_status ) {
		$support_val = __( 'Support ended', 'digistore' );
	} elseif ( 'limited' === $support_status ) {
		$support_val = __( 'Limited support', 'digistore' );
	} else {
		$support_val = __( '6 months included', 'digistore' );
	}

	return array(
		array( 'icon' => 'fa-solid fa-bolt', 'label' => __( 'Delivery', 'digistore' ), 'value' => $is_digital ? __( 'Instant download', 'digistore' ) : __( 'Fast delivery', 'digistore' ) ),
		array( 'icon' => 'fa-solid fa-rotate', 'label' => __( 'Updates', 'digistore' ), 'value' => __( 'Lifetime & free', 'digistore' ) ),
		array( 'icon' => 'fa-solid fa-headset', 'label' => __( 'Support', 'digistore' ), 'value' => $support_val ),
		array( 'icon' => 'fa-solid fa-rotate-left', 'label' => __( 'Guarantee', 'digistore' ), 'value' => __( '30-day refund', 'digistore' ) ),
	);
}

/**
 * Format badge HTML.
 */
function digistore_price_badge( $badge = '', $type = 'hot' ) {
	if ( empty( $badge ) ) {
		return '';
	}
	$type = in_array( $type, array( 'hot', 'new', 'top', 'sale' ), true ) ? $type : 'hot';
	return '<span class="badge badge--' . esc_attr( $type ) . '">' . esc_html( $badge ) . '</span>';
}

/**
 * Return decoded currency symbol (prevents HTML entity double-escaping in JS/text contexts).
 */
function digistore_currency_symbol( $currency = '' ) {
	$raw = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol( $currency ) : '$';
	return html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' );
}

/**
 * Format price currency.
 */
function digistore_format_price( $price ) {
	if ( function_exists( 'wc_price' ) ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $price ) ), ENT_QUOTES, 'UTF-8' );
	}
	$symbol = digistore_currency_symbol();
	return $symbol . ' ' . number_format( floatval( $price ), 2 );
}

/**
 * Breadcrumbs generator with Schema.org markup.
 */
function digistore_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}

	echo '<nav class="bcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'digistore' ) . '">';
	echo '<div class="wrap">';
	echo '<ol itemscope itemtype="https://schema.org/BreadcrumbList">';

	// Home
	echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
	echo '<a itemprop="item" href="' . esc_url( home_url( '/' ) ) . '"><span itemprop="name">' . esc_html__( 'Home', 'digistore' ) . '</span></a>';
	echo '<meta itemprop="position" content="1" />';
	echo '</li>';
	echo '<li class="sep" aria-hidden="true">/</li>';

	$position = 2;

	if ( is_singular( 'product' ) ) {
		$terms = get_the_terms( get_the_ID(), 'product_cat' );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$term = array_shift( $terms );
			echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
			echo '<a itemprop="item" href="' . esc_url( get_term_link( $term ) ) . '"><span itemprop="name">' . esc_html( $term->name ) . '</span></a>';
			echo '<meta itemprop="position" content="' . esc_attr( $position++ ) . '" />';
			echo '</li>';
			echo '<li class="sep" aria-hidden="true">/</li>';
		} else {
			echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
			echo '<a itemprop="item" href="' . esc_url( get_post_type_archive_link( 'product' ) ) . '"><span itemprop="name">' . esc_html__( 'Products', 'digistore' ) . '</span></a>';
			echo '<meta itemprop="position" content="' . esc_attr( $position++ ) . '" />';
			echo '</li>';
			echo '<li class="sep" aria-hidden="true">/</li>';
		}
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">';
		echo '<span itemprop="name">' . esc_html( get_the_title() ) . '</span>';
		echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
		echo '</li>';
	} elseif ( is_post_type_archive( 'product' ) || is_tax( 'product_cat' ) ) {
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">';
		echo '<span itemprop="name">' . ( is_tax() ? esc_html( single_term_title( '', false ) ) : esc_html__( 'Products', 'digistore' ) ) . '</span>';
		echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
		echo '</li>';
	} elseif ( is_singular() ) {
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">';
		echo '<span itemprop="name">' . esc_html( get_the_title() ) . '</span>';
		echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
		echo '</li>';
	} elseif ( is_archive() ) {
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">';
		echo '<span itemprop="name">' . esc_html( get_the_archive_title() ) . '</span>';
		echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
		echo '</li>';
	} elseif ( is_search() ) {
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">';
		echo '<span itemprop="name">' . sprintf( esc_html__( 'Search: %s', 'digistore' ), get_search_query() ) . '</span>';
		echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
		echo '</li>';
	} elseif ( is_404() ) {
		echo '<li aria-current="page"><span>' . esc_html__( 'Page Not Found', 'digistore' ) . '</span></li>';
	}

	echo '</ol>';
	echo '</div>';
	echo '</nav>';
}
