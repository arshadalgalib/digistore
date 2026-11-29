<?php
/**
 * Template part: Shop category pills (dynamic product_cat).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pills   = digistore_shop_pills();
$state   = isset( $args['state'] ) && is_array( $args['state'] ) ? $args['state'] : digistore_shop_parse_state();
$active  = $state['cats'];
$is_all  = empty( $active );
$shop_url = get_post_type_archive_link( 'product' ) ?: home_url( '/shop/' );
?>
<div class="catrow" id="catrow" role="tablist" aria-label="<?php esc_attr_e( 'Product categories', 'digistore' ); ?>">
	<button type="button" class="catpill<?php echo $is_all ? ' on' : ''; ?>" data-cat="all" role="tab" aria-selected="<?php echo $is_all ? 'true' : 'false'; ?>">
		<i class="fa-solid fa-layer-group"></i> <?php esc_html_e( 'All products', 'digistore' ); ?> <span class="n"><?php echo esc_html( number_format_i18n( $pills['total'] ) ); ?></span>
	</button>
	<?php foreach ( $pills['items'] as $p ) : ?>
		<?php
		$on  = in_array( $p['slug'], $active, true );
		$url = $on ? $shop_url : get_term_link( get_term_by( 'slug', $p['slug'], 'product_cat' ) );
		?>
		<button type="button" class="catpill<?php echo $on ? ' on' : ''; ?>" data-cat="<?php echo esc_attr( $p['slug'] ); ?>" data-url="<?php echo esc_url( is_wp_error( $url ) ? $shop_url : $url ); ?>" role="tab" aria-selected="<?php echo $on ? 'true' : 'false'; ?>">
			<i class="<?php echo esc_attr( $p['icon'] ); ?>"></i> <?php echo esc_html( $p['label'] ); ?> <span class="n"><?php echo esc_html( number_format_i18n( $p['count'] ) ); ?></span>
		</button>
	<?php endforeach; ?>
</div>
