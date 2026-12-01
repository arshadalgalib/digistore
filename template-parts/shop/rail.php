<?php
/**
 * Template part: Shop filter rail (dynamic facets, no hardcoded arrays).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$state  = isset( $args['state'] ) && is_array( $args['state'] ) ? $args['state'] : digistore_shop_parse_state();
$ns     = isset( $args['ns'] ) ? (string) $args['ns'] : '';
$groups = digistore_shop_filter_groups();
$bounds = digistore_shop_price_bounds();
$cur    = function_exists( 'digistore_currency_symbol' ) ? digistore_currency_symbol() : '$';

$pills = digistore_shop_pills();
$terms_by_parent = array();
foreach ( $pills['items'] as $p ) {
	$terms_by_parent[] = $p;
}

$attr_filters = in_array( 'attrs', $groups, true ) ? digistore_shop_attr_filters() : array();
$tags = array();
if ( in_array( 'tags', $groups, true ) ) {
	$tags = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => true, 'number' => 30, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $tags ) ) {
		$tags = array();
	}
}
?>
<div class="rail__hd">
	<h3><i class="fa-solid fa-sliders"></i> <?php esc_html_e( 'Filters', 'digistore' ); ?></h3>
	<button type="button" data-clear-all><?php esc_html_e( 'Clear all', 'digistore' ); ?></button>
</div>

<div data-rail-filters>
<?php foreach ( $groups as $g ) : ?>

	<?php if ( 'search' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Search', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<input class="input" data-shop-search type="search" placeholder="<?php esc_attr_e( 'Search products…', 'digistore' ); ?>" value="<?php echo esc_attr( $state['q'] ); ?>" aria-label="<?php esc_attr_e( 'Search products', 'digistore' ); ?>">
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'cats' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Category', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<?php foreach ( $terms_by_parent as $p ) : ?>
				<label class="fopt"><input type="checkbox" data-f="cat" value="<?php echo esc_attr( $p['slug'] ); ?>"<?php checked( in_array( $p['slug'], $state['cats'], true ) ); ?>><span><i class="<?php echo esc_attr( $p['icon'] ); ?>" style="width:18px;color:var(--text-3);margin-right:5px"></i><?php echo esc_html( $p['label'] ); ?></span><span class="n"><?php echo esc_html( number_format_i18n( $p['count'] ) ); ?></span></label>
				<?php foreach ( $p['kids'] as $k ) : ?>
					<label class="fopt" style="padding-left:28px"><input type="checkbox" data-f="cat" value="<?php echo esc_attr( $k['slug'] ); ?>"<?php checked( in_array( $k['slug'], $state['cats'], true ) ); ?>><span><?php echo esc_html( $k['label'] ); ?></span><span class="n"><?php echo esc_html( number_format_i18n( $k['count'] ) ); ?></span></label>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'price' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Price range', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<div class="prange">
				<div class="prange__vals">
					<input type="number" data-pmin value="<?php echo esc_attr( null !== $state['min'] ? $state['min'] : $bounds['min'] ); ?>" min="<?php echo esc_attr( $bounds['min'] ); ?>" max="<?php echo esc_attr( $bounds['max'] ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'digistore' ); ?>">
					<span>—</span>
					<input type="number" data-pmax value="<?php echo esc_attr( null !== $state['max'] ? $state['max'] : $bounds['max'] ); ?>" min="<?php echo esc_attr( $bounds['min'] ); ?>" max="<?php echo esc_attr( $bounds['max'] ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'digistore' ); ?>">
				</div>
				<div class="slider" data-slider data-lo="<?php echo esc_attr( $bounds['min'] ); ?>" data-hi="<?php echo esc_attr( $bounds['max'] ); ?>">
					<div class="slider__track"></div>
					<div class="slider__fill" data-fill></div>
					<input type="range" data-rmin min="<?php echo esc_attr( $bounds['min'] ); ?>" max="<?php echo esc_attr( $bounds['max'] ); ?>" step="1" value="<?php echo esc_attr( null !== $state['min'] ? $state['min'] : $bounds['min'] ); ?>" aria-label="<?php esc_attr_e( 'Min price slider', 'digistore' ); ?>">
					<input type="range" data-rmax min="<?php echo esc_attr( $bounds['min'] ); ?>" max="<?php echo esc_attr( $bounds['max'] ); ?>" step="1" value="<?php echo esc_attr( null !== $state['max'] ? $state['max'] : $bounds['max'] ); ?>" aria-label="<?php esc_attr_e( 'Max price slider', 'digistore' ); ?>">
				</div>
				<p class="muted" style="font-size:.76rem;margin-top:8px"><?php echo esc_html( $cur ); ?><span data-lo-txt><?php echo esc_html( $bounds['min'] ); ?></span> — <?php echo esc_html( $cur ); ?><span data-hi-txt><?php echo esc_html( $bounds['max'] ); ?></span></p>
			</div>
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'rating' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Rating', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<?php foreach ( array( 5, 4, 3 ) as $r ) : ?>
				<label class="fopt"><input type="checkbox" data-f="rating" value="<?php echo esc_attr( $r ); ?>"<?php checked( in_array( (string) $r, $state['ratings'], true ) ); ?>><span class="stars"><?php echo esc_html( str_repeat( '★', $r ) . str_repeat( '☆', 5 - $r ) ); ?></span><span style="font-size:.8rem"><?php echo 5 === $r ? esc_html__( '5.0 only', 'digistore' ) : esc_html( sprintf( __( '%d.0 & up', 'digistore' ), $r ) ); ?></span></label>
			<?php endforeach; ?>
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'attrs' === $g ) : ?>
		<?php foreach ( $attr_filters as $af ) : ?>
		<div class="fgroup open">
			<button type="button" class="fgroup__hd" data-acc><?php echo esc_html( $af['label'] ); ?> <i class="fa-solid fa-chevron-down"></i></button>
			<div class="fgroup__bd"><div class="fgroup__in">
				<?php foreach ( $af['terms'] as $t ) : ?>
					<label class="fopt"><input type="checkbox" data-f="attr" data-tax="<?php echo esc_attr( $af['tax'] ); ?>" value="<?php echo esc_attr( $t->slug ); ?>"<?php checked( in_array( $t->slug, $state['attrs'][ $af['tax'] ] ?? array(), true ) ); ?>><span><?php echo esc_html( $t->name ); ?></span><span class="n"><?php echo esc_html( number_format_i18n( $t->count ) ); ?></span></label>
				<?php endforeach; ?>
			</div></div>
		</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( 'tags' === $g && $tags ) : ?>
	<div class="fgroup">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Popular tags', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<div class="tags"><?php foreach ( $tags as $t ) : ?><button type="button" class="tagbtn<?php echo in_array( $t->slug, $state['tags'], true ) ? ' on' : ''; ?>" data-tag="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></button><?php endforeach; ?></div>
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'stock' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Availability', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<label class="fopt"><input type="radio" name="<?php echo esc_attr( $ns ); ?>stock" data-f="stock" value=""<?php checked( '' === $state['stock'] ); ?>><span><?php esc_html_e( 'All', 'digistore' ); ?></span></label>
			<label class="fopt"><input type="radio" name="<?php echo esc_attr( $ns ); ?>stock" data-f="stock" value="instock"<?php checked( 'instock' === $state['stock'] ); ?>><span><?php esc_html_e( 'In stock', 'digistore' ); ?></span></label>
			<label class="fopt"><input type="radio" name="<?php echo esc_attr( $ns ); ?>stock" data-f="stock" value="outofstock"<?php checked( 'outofstock' === $state['stock'] ); ?>><span><?php esc_html_e( 'Out of stock', 'digistore' ); ?></span></label>
		</div></div>
	</div>
	<?php endif; ?>

	<?php if ( 'sale' === $g ) : ?>
	<div class="fgroup open">
		<button type="button" class="fgroup__hd" data-acc><?php esc_html_e( 'Offers', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i></button>
		<div class="fgroup__bd"><div class="fgroup__in">
			<label class="fopt"><input type="checkbox" data-f="sale"<?php checked( $state['sale'] ); ?>><span><i class="fa-solid fa-tag" style="color:var(--pink-500);margin-right:5px"></i><?php esc_html_e( 'On sale only', 'digistore' ); ?></span></label>
		</div></div>
	</div>
	<?php endif; ?>

<?php endforeach; ?>
</div>

<?php if ( get_theme_mod( 'digistore_shop_promo', true ) ) : ?>
<div class="rail-promo">
	<h4><?php echo esc_html( get_theme_mod( 'digistore_shop_promo_title', __( 'Save 45% with a membership', 'digistore' ) ) ); ?></h4>
	<p><?php echo esc_html( get_theme_mod( 'digistore_shop_promo_sub', __( 'Unlimited downloads and priority support.', 'digistore' ) ) ); ?></p>
	<a href="<?php echo esc_url( get_theme_mod( 'digistore_shop_promo_url', home_url( '/#pricing' ) ) ); ?>" class="btn btn--white btn--sm btn--block" style="position:relative"><?php esc_html_e( 'View plans', 'digistore' ); ?></a>
</div>
<?php endif; ?>
