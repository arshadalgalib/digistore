<?php
/**
 * Template part: Shop toolbar (counts, sort, per-page, view toggle).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$state   = isset( $args['state'] ) ? $args['state'] : digistore_shop_parse_state();
$query   = isset( $args['query'] ) ? $args['query'] : null;
$perpage = isset( $args['perpage'] ) ? absint( $args['perpage'] ) : 12;

$total = $query ? (int) $query->found_posts : 0;
$paged = $query ? max( 1, (int) $query->get( 'paged' ) ) : $state['paged'];
$ppp   = $query ? (int) $query->get( 'posts_per_page' ) : $perpage;
$start = $total ? ( $paged - 1 ) * $ppp + 1 : 0;
$end   = min( $total, $paged * $ppp );

$sorts = array(
	'default'    => __( 'Default', 'digistore' ),
	'popularity' => __( 'Most popular', 'digistore' ),
	'date'       => __( 'Newest first', 'digistore' ),
	'price-asc'  => __( 'Price: low → high', 'digistore' ),
	'price-desc' => __( 'Price: high → low', 'digistore' ),
	'rating'     => __( 'Top rated', 'digistore' ),
	'sale'       => __( 'On sale', 'digistore' ),
);
?>
<div class="toolbar">
	<p class="toolbar__count">
		<?php
		echo wp_kses_post(
			sprintf(
				/* translators: 1: range start-end, 2: total */
				__( 'Showing <b>%1$s</b> of <b>%2$s</b> products', 'digistore' ),
				$total ? ( number_format_i18n( $start ) . '–' . number_format_i18n( $end ) ) : '0',
				number_format_i18n( $total )
			)
		);
		?>
	</p>

	<div class="toolbar__right">
		<button type="button" class="btn btn--ghost btn--sm filter-mobile" data-open-filters><i class="fa-solid fa-sliders"></i> <?php esc_html_e( 'Filters', 'digistore' ); ?> <span data-fcount-badge style="display:none;background:var(--brand-600);color:#fff;border-radius:99px;padding:1px 7px;font-size:.7rem;margin-left:2px">0</span></button>

		<label class="screen-reader-text" for="dsPerPage"><?php esc_html_e( 'Items per page', 'digistore' ); ?></label>
		<select class="input" id="dsPerPage" data-perpage style="min-height:40px;width:auto;font-size:.84rem">
			<?php foreach ( array( 12, 6, 18, 24 ) as $n ) : ?>
				<option value="<?php echo esc_attr( $n ); ?>"<?php selected( $ppp, $n ); ?>><?php echo esc_html( sprintf( __( '%d / page', 'digistore' ), $n ) ); ?></option>
			<?php endforeach; ?>
		</select>

		<label class="screen-reader-text" for="dsSort"><?php esc_html_e( 'Sort products', 'digistore' ); ?></label>
		<select class="input" id="dsSort" data-sort style="min-height:40px;width:auto;font-size:.84rem">
			<?php foreach ( $sorts as $v => $l ) : ?>
				<option value="<?php echo esc_attr( $v ); ?>"<?php selected( $state['orderby'], $v ); ?>><?php echo esc_html( $l ); ?></option>
			<?php endforeach; ?>
		</select>

		<div class="viewtog" role="group" aria-label="<?php esc_attr_e( 'View mode', 'digistore' ); ?>">
			<button type="button" data-view="grid" class="<?php echo 'grid' === $state['view'] ? 'on' : ''; ?>" aria-label="<?php esc_attr_e( 'Grid view', 'digistore' ); ?>"><i class="fa-solid fa-grip"></i></button>
			<button type="button" data-view="list" class="<?php echo 'list' === $state['view'] ? 'on' : ''; ?>" aria-label="<?php esc_attr_e( 'List view', 'digistore' ); ?>"><i class="fa-solid fa-list"></i></button>
		</div>
	</div>
</div>

<div class="chips" data-chips></div>
