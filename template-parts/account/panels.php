<?php
/**
 * Template part: My Account panels (100% dynamic WooCommerce data).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user = wp_get_current_user();
if ( ! $user->exists() ) {
	return;
}
$uid = $user->ID;
$menu = digistore_account_menu_items();
$current = isset( $_GET['acc'] ) ? sanitize_key( $_GET['acc'] ) : 'dashboard';
if ( ! isset( $menu[ $current ] ) ) {
	$keys = array_keys( $menu );
	$current = $keys ? $keys[0] : 'dashboard';
}
$stats = digistore_customer_stats( $uid );
$first = $user->first_name ? $user->first_name : $user->display_name;
$active = function( $id ) use ( $current ) {
	return $current === $id ? ' active' : '';
};
$browse_url = get_post_type_archive_link( 'product' ) ?: home_url( '/#products' );
?>
<div class="main" id="accMain" role="region" aria-label="<?php esc_attr_e( 'Account content', 'digistore' ); ?>">

	<!-- Mobile account nav -->
	<nav class="acc-mnav" aria-label="<?php esc_attr_e( 'Account navigation', 'digistore' ); ?>">
		<?php foreach ( $menu as $id => $item ) : ?>
			<a href="#<?php echo esc_attr( $id ); ?>" data-page="<?php echo esc_attr( $id ); ?>" class="acc-mnav__link<?php echo $active( $id ); ?>"><i class="<?php echo esc_attr( $item['icon'] ); ?>"></i> <?php echo esc_html( $item['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ( isset( $menu['dashboard'] ) ) : ?>
	<div class="acc-page<?php echo $active( 'dashboard' ); ?>" id="pg-dashboard">
		<div class="ph">
			<div>
				<h1><?php echo esc_html( get_theme_mod( 'digistore_acc_welcome', __( 'Welcome back,', 'digistore' ) ) ); ?> <span class="grad"><?php echo esc_html( $first ); ?></span></h1>
				<p><?php esc_html_e( "Here's what's happening with your account today.", 'digistore' ); ?></p>
			</div>
			<a href="<?php echo esc_url( $browse_url ); ?>" class="btn btn--brand btn--sm"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Browse products', 'digistore' ); ?></a>
		</div>

		<?php if ( get_theme_mod( 'digistore_acc_kpi', true ) ) : ?>
		<div class="kpi">
			<div class="kpi__card"><div class="kpi__ico" style="background:var(--brand-50);color:var(--brand-600)"><i class="fa-solid fa-bag-shopping"></i></div><div><div class="kpi__val"><?php echo esc_html( number_format_i18n( $stats['orders'] ) ); ?></div><div class="kpi__lbl"><?php esc_html_e( 'Total purchases', 'digistore' ); ?></div><?php if ( $stats['orders_month'] ) : ?><span class="kpi__trend up"><i class="fa-solid fa-arrow-up"></i> <?php echo esc_html( sprintf( __( '%d this month', 'digistore' ), $stats['orders_month'] ) ); ?></span><?php endif; ?></div></div>
			<div class="kpi__card"><div class="kpi__ico" style="background:var(--mint-50);color:var(--mint-500)"><i class="fa-solid fa-cloud-arrow-down"></i></div><div><div class="kpi__val"><?php echo esc_html( number_format_i18n( $stats['downloads'] ) ); ?></div><div class="kpi__lbl"><?php esc_html_e( 'Active downloads', 'digistore' ); ?></div></div></div>
			<div class="kpi__card"><div class="kpi__ico" style="background:var(--pink-50);color:var(--pink-500)"><i class="fa-regular fa-heart"></i></div><div><div class="kpi__val" id="kpiWish"><?php echo esc_html( number_format_i18n( $stats['wishlist'] ) ); ?></div><div class="kpi__lbl"><?php esc_html_e( 'Wishlist items', 'digistore' ); ?></div></div></div>
			<div class="kpi__card"><div class="kpi__ico" style="background:var(--amber-50);color:var(--amber-500)"><i class="fa-solid fa-life-ring"></i></div><div><div class="kpi__val"><?php echo esc_html( number_format_i18n( $stats['tickets'] ) ); ?></div><div class="kpi__lbl"><?php esc_html_e( 'Open tickets', 'digistore' ); ?></div><?php if ( $stats['tickets'] ) : ?><span class="kpi__trend dn"><i class="fa-solid fa-clock"></i> <?php esc_html_e( 'Awaiting reply', 'digistore' ); ?></span><?php endif; ?></div></div>
		</div>
		<?php endif; ?>

		<?php if ( get_theme_mod( 'digistore_acc_qa', true ) ) : ?>
		<div class="qa">
			<?php
			$qa = array(
				array( 'downloads', 'fa-cloud-arrow-down', 'var(--brand-50);color:var(--brand-600)', __( 'My downloads', 'digistore' ), __( 'Access & re-download files', 'digistore' ) ),
				array( 'orders', 'fa-receipt', 'var(--sky-50);color:var(--sky-500)', __( 'Order history', 'digistore' ), __( 'Receipts & invoices', 'digistore' ) ),
				array( 'refunds', 'fa-rotate-left', 'var(--mint-50);color:var(--mint-500)', __( 'Refund requests', 'digistore' ), __( 'Track & request refunds', 'digistore' ) ),
				array( 'docs', 'fa-book-open', 'var(--brand-50);color:var(--brand-600)', __( 'Documentation', 'digistore' ), __( 'Guides for your products', 'digistore' ) ),
				array( 'wishlist', 'fa-heart', 'var(--pink-50);color:var(--pink-500)', __( 'Wishlist', 'digistore' ), __( 'Saved items for later', 'digistore' ) ),
				array( 'tickets', 'fa-life-ring', 'var(--amber-50);color:var(--amber-500)', __( 'Support', 'digistore' ), __( 'Open & track tickets', 'digistore' ) ),
				array( 'settings', 'fa-gear', 'var(--surface-3);color:var(--text)', __( 'Account settings', 'digistore' ), __( 'Profile, password, billing', 'digistore' ) ),
			);
			foreach ( $qa as $q ) {
				if ( ! isset( $menu[ $q[0] ] ) ) {
					continue;
				}
				?>
				<a class="qa__card" data-goto="<?php echo esc_attr( $q[0] ); ?>" href="#<?php echo esc_attr( $q[0] ); ?>"><i style="background:<?php echo esc_attr( $q[2] ); ?>" class="fa-solid <?php echo esc_attr( $q[1] ); ?>"></i><h4><?php echo esc_html( $q[3] ); ?></h4><p><?php echo esc_html( $q[4] ); ?></p></a>
				<?php
			}
			?>
		</div>
		<?php endif; ?>

		<?php if ( get_theme_mod( 'digistore_acc_feed', true ) ) :
			$feed = digistore_activity_feed( $uid, 6 );
			?>
				<div class="feed">
					<div class="feed__hd"><h3><?php esc_html_e( 'Recent activity', 'digistore' ); ?></h3><button type="button" class="btn btn--xs btn--ghost" data-goto="orders"><?php esc_html_e( 'View all', 'digistore' ); ?></button></div>
					<?php if ( empty( $feed ) ) : ?>
						<div class="feed__empty"><div class="feed__txt"><h5><?php esc_html_e( 'Nothing yet — your orders and replies will show here.', 'digistore' ); ?></h5></div></div>
					<?php else : ?>
					<?php foreach ( $feed as $f ) : ?>
						<div class="feed__row">
							<div class="feed__ico" style="background:<?php echo esc_attr( $f['bg'] ); ?>"><i class="<?php echo esc_attr( $f['icon'] ); ?>"></i></div>
							<div class="feed__txt"><h5><?php echo esc_html( $f['title'] ); ?></h5><span><?php echo esc_html( $f['time'] ); ?></span></div>
							<a class="feed__act" href="<?php echo esc_url( $f['link'] ); ?>"><?php echo esc_html( $f['link_label'] ); ?></a>
						</div>
					<?php endforeach; ?>
					<?php endif; ?>
				</div>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['downloads'] ) ) :
		$dls = digistore_customer_downloads( $uid );
		?>
	<div class="acc-page<?php echo $active( 'downloads' ); ?>" id="pg-downloads">
		<div class="ph"><div><h1><?php esc_html_e( 'My Downloads', 'digistore' ); ?></h1><p><?php esc_html_e( 'Secure downloads, version history and updates — links are personal and expire automatically.', 'digistore' ); ?></p></div></div>
		<?php
		if ( function_exists( 'dsd_center' ) && function_exists( 'dsd_is_enabled' ) && dsd_is_enabled() ) {
			dsd_center( $uid );
		} else {
			$dls = digistore_customer_downloads( $uid );
			if ( empty( $dls ) ) : ?>
			<div class="feed"><div class="feed__empty"><div class="feed__txt"><h5><?php esc_html_e( 'No downloads yet', 'digistore' ); ?></h5><span><?php esc_html_e( 'Your purchased files will appear here.', 'digistore' ); ?></span></div><a class="feed__act" href="<?php echo esc_url( $browse_url ); ?>"><?php esc_html_e( 'Browse products', 'digistore' ); ?></a></div></div>
		<?php else : ?>
			<div class="dl-grid">
				<?php foreach ( $dls as $d ) : ?>
					<div class="dl">
						<?php if ( $d['image'] ) : ?><img src="<?php echo esc_url( $d['image'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="dl__ico"><i class="fa-solid fa-file-arrow-down"></i></span><?php endif; ?>
						<div class="dl__info">
							<h4><?php echo esc_html( $d['product'] ); ?></h4>
							<div class="meta">
								<?php if ( $d['version'] ) : ?><span>v<b><?php echo esc_html( ltrim( $d['version'], 'v' ) ); ?></b></span><?php endif; ?>
								<?php if ( ! empty( $d['updated'] ) ) : ?><span><?php esc_html_e( 'Updated', 'digistore' ); ?> <b><?php echo esc_html( $d['updated'] ); ?></b></span><?php endif; ?>
								<?php if ( $d['file'] ) : ?><span><?php echo esc_html( $d['file'] ); ?></span><?php endif; ?>
								<?php if ( '' !== $d['remaining'] && is_numeric( $d['remaining'] ) ) : ?><span><?php echo esc_html( sprintf( __( '%s left', 'digistore' ), $d['remaining'] ) ); ?></span><?php endif; ?>
								<?php if ( ! empty( $d['expires'] ) && 'never' !== $d['expires'] ) : ?><span><?php echo esc_html( sprintf( __( 'Expires %s', 'digistore' ), date_i18n( get_option( 'date_format' ), strtotime( $d['expires'] ) ) ) ); ?></span><?php endif; ?>
							</div>
						</div>
						<div class="dl__act">
							<?php if ( $d['url'] ) : ?><a class="btn btn--brand btn--sm" href="<?php echo esc_url( $d['url'] ); ?>"><i class="fa-solid fa-download"></i> <?php echo $d['version'] ? esc_html( sprintf( __( 'Download v%s', 'digistore' ), ltrim( $d['version'], 'v' ) ) ) : esc_html__( 'Download', 'digistore' ); ?></a><?php endif; ?>
							<?php if ( $d['product_id'] ) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url( get_permalink( $d['product_id'] ) . '#product-docs' ); ?>"><i class="fa-solid fa-book"></i> <?php esc_html_e( 'Docs', 'digistore' ); ?></a><?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php
			endif; // empty($dls)
		} // dsd fallback
		?>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['orders'] ) ) :
		$paged = isset( $_GET['opage'] ) ? max( 1, absint( $_GET['opage'] ) ) : 1;
		list( $orders, $pages, $total ) = digistore_customer_orders_query( $uid, $paged, 10 );
		?>
	<div class="acc-page<?php echo $active( 'orders' ); ?>" id="pg-orders">
		<div class="ph"><div><h1><?php esc_html_e( 'Order History', 'digistore' ); ?></h1><p><?php esc_html_e( 'All your purchases and invoices in one place.', 'digistore' ); ?></p></div></div>
		<?php if ( empty( $orders ) ) : ?>
			<div class="feed"><div class="feed__empty"><div class="feed__txt"><h5><?php esc_html_e( 'No orders yet', 'digistore' ); ?></h5><span><?php esc_html_e( 'Your order history will appear here.', 'digistore' ); ?></span></div><a class="feed__act" href="<?php echo esc_url( $browse_url ); ?>"><?php esc_html_e( 'Browse products', 'digistore' ); ?></a></div></div>
		<?php else : ?>
			<div style="overflow-x:auto;border-radius:var(--r-lg)">
				<table class="otable">
					<thead><tr><th><?php esc_html_e( 'Order ID', 'digistore' ); ?></th><th><?php esc_html_e( 'Date', 'digistore' ); ?></th><th><?php esc_html_e( 'Items', 'digistore' ); ?></th><th><?php esc_html_e( 'Total', 'digistore' ); ?></th><th><?php esc_html_e( 'Status', 'digistore' ); ?></th><th><?php esc_html_e( 'Actions', 'digistore' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $orders as $o ) :
							$names = array();
							foreach ( $o->get_items() as $it ) {
								$names[] = $it->get_name() . ( $it->get_quantity() > 1 ? ' × ' . $it->get_quantity() : '' );
							}
							$st = $o->get_status();
							$cls = in_array( $st, array( 'completed', 'processing' ), true ) ? 'completed' : ( in_array( $st, array( 'refunded', 'cancelled', 'failed' ), true ) ? 'refunded' : 'pending' );
							$tickets_enabled = ! function_exists( 'dsp_is_enabled' ) || dsp_is_enabled();
							$order_tickets = $tickets_enabled && function_exists( 'dsp_for_order' ) ? dsp_for_order( $o->get_id(), $uid ) : array();
							$ticket_create_url = ( $tickets_enabled && function_exists( 'dsp_order_url' ) ) ? dsp_order_url( $o->get_id() ) : '';
							$ticket_view_url = ( $tickets_enabled && ! empty( $order_tickets ) && function_exists( 'dsp_order_url' ) ) ? dsp_order_url( $o->get_id(), true ) : '';
							$refund_url = ( function_exists( 'dsr_is_enabled' ) && dsr_is_enabled() && function_exists( 'dsr_new_request_url' ) ) ? dsr_new_request_url( $o->get_id() ) : '';
							?>
							<tr>
								<td><a class="oid" href="<?php echo esc_url( $o->get_view_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a></td>
								<td><?php echo esc_html( function_exists( 'wc_format_datetime' ) ? wc_format_datetime( $o->get_date_created(), get_option( 'date_format' ) ) : ( $o->get_date_created() ? $o->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '' ) ); ?></td>
								<td><?php echo esc_html( implode( ', ', array_slice( $names, 0, 3 ) ) ); ?><?php echo count( $names ) > 3 ? ' +' . ( count( $names ) - 3 ) : ''; ?></td>
								<td><b><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></b></td>
								<td><span class="stat-pill <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $st ) : ucfirst( $st ) ); ?></span></td>
								<td><div class="ds-order-actions"><a class="btn btn--xs btn--ghost" href="<?php echo esc_url( $o->get_view_order_url() ); ?>"><?php esc_html_e( 'View Order', 'digistore' ); ?></a><?php if ( $refund_url ) : ?><a class="btn btn--xs btn--soft" href="<?php echo esc_url( $refund_url ); ?>"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <?php esc_html_e( 'Request a Refund', 'digistore' ); ?></a><?php endif; ?><?php if ( $ticket_create_url ) : ?><a class="btn btn--xs btn--soft" href="<?php echo esc_url( $ticket_create_url ); ?>"><i class="fa-solid fa-life-ring" aria-hidden="true"></i> <?php esc_html_e( 'Create Support Ticket', 'digistore' ); ?></a><?php endif; ?><?php if ( $ticket_view_url ) : ?><a class="btn btn--xs btn--ghost" href="<?php echo esc_url( $ticket_view_url ); ?>"><i class="fa-solid fa-comments" aria-hidden="true"></i> <?php esc_html_e( 'View Support Tickets', 'digistore' ); ?></a><?php endif; ?></div></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ( $pages > 1 ) : ?>
				<div class="ds-pager">
					<?php for ( $p = 1; $p <= $pages; $p++ ) : ?>
						<a class="btn btn--xs <?php echo $p === $paged ? 'btn--brand' : 'btn--ghost'; ?>" href="<?php echo esc_url( add_query_arg( array( 'acc' => 'orders', 'opage' => $p ) ) ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php endif; ?>


	<?php if ( isset( $menu['docs'] ) ) :
		$my_docs = function_exists( 'dkb_my_products_docs' ) ? dkb_my_products_docs( $uid ) : array();
		$doc_filter = isset( $_GET['doc_product'] ) ? absint( $_GET['doc_product'] ) : 0;
		?>
	<div class="acc-page<?php echo $active( 'docs' ); ?>" id="pg-docs">
		<div class="ph"><div><h1><?php esc_html_e( 'Documentation', 'digistore' ); ?></h1><p><?php esc_html_e( 'Guides for your products first — installation, troubleshooting, licensing and updates.', 'digistore' ); ?></p></div>
		<?php if ( function_exists( 'dkb_archive_url' ) ) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url( dkb_archive_url() ); ?>"><i class="fa-solid fa-book-open"></i> <?php esc_html_e( 'Full Help Center', 'digistore' ); ?></a><?php endif; ?></div>
		<?php if ( $my_docs ) : ?>
			<h3 style="margin:0 0 12px"><?php esc_html_e( 'My products', 'digistore' ); ?></h3>
			<div class="dl-grid">
				<?php foreach ( $my_docs as $md ) : ?>
					<div class="dl">
						<span class="dl__ico"><i class="fa-solid fa-book-open"></i></span>
						<div class="dl__info">
							<h4><?php echo esc_html( $md['title'] ); ?></h4>
							<div class="meta"><span><?php echo esc_html( sprintf( _n( '%d article', '%d articles', $md['count'], 'digistore' ), $md['count'] ) ); ?></span></div>
						</div>
						<div class="dl__act"><a class="btn btn--brand btn--sm" href="<?php echo esc_url( add_query_arg( array( 'acc' => 'docs', 'doc_product' => $md['product_id'] ) ) ); ?>"><?php esc_html_e( 'View guides', 'digistore' ); ?></a></div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<h3 style="margin:22px 0 12px"><?php echo $doc_filter ? esc_html( sprintf( __( 'Guides: %s', 'digistore' ), get_the_title( $doc_filter ) ) ) : esc_html__( 'Browse documentation', 'digistore' ); ?></h3>
		<form method="get" class="dsp-filters" style="margin-bottom:14px">
			<input type="hidden" name="acc" value="docs">
			<div class="dsp-filter-row">
				<input type="search" name="doc_s" value="<?php echo esc_attr( $_GET['doc_s'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Search guides…', 'digistore' ); ?>" aria-label="<?php esc_attr_e( 'Search documentation', 'digistore' ); ?>">
				<?php if ( $my_docs ) : ?>
					<select name="doc_product" aria-label="<?php esc_attr_e( 'Product', 'digistore' ); ?>">
						<option value="0"><?php esc_html_e( 'All products', 'digistore' ); ?></option>
						<?php foreach ( $my_docs as $md ) : ?>
							<option value="<?php echo esc_attr( $md['product_id'] ); ?>" <?php selected( $doc_filter, $md['product_id'] ); ?>><?php echo esc_html( $md['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				<button type="submit" class="btn btn--soft btn--sm"><?php esc_html_e( 'Search', 'digistore' ); ?></button>
			</div>
		</form>
		<div class="feed">
			<?php
			$doc_q = isset( $_GET['doc_s'] ) ? sanitize_text_field( wp_unslash( $_GET['doc_s'] ) ) : '';
			$dargs = function_exists( 'dkb_base_args' ) ? dkb_base_args( array( 'posts_per_page' => 8, 'no_found_rows' => true ) ) : array( 'post_type' => 'post', 'posts_per_page' => 8 );
			if ( '' !== $doc_q ) {
				$dargs['s'] = $doc_q;
			}
			if ( $doc_filter ) {
				$dargs['meta_query'][] = function_exists( 'dkb_product_meta_clause' )
					? dkb_product_meta_clause( $doc_filter )
					: array(
						'relation' => 'OR',
						array( 'key' => '_dkb_products', 'value' => 'i:' . absint( $doc_filter ) . ';', 'compare' => 'LIKE' ),
						array( 'key' => '_dkb_products', 'value' => '"' . absint( $doc_filter ) . '"', 'compare' => 'LIKE' ),
					);
			}
			$dloop = new WP_Query( $dargs );
			if ( $dloop->have_posts() ) :
				while ( $dloop->have_posts() ) : $dloop->the_post();
					if ( function_exists( 'dkb_can_view' ) && ! dkb_can_view( get_the_ID() ) ) continue;
					?>
					<div class="feed__row">
						<div class="feed__ico" style="background:var(--brand-50);color:var(--brand-600)"><i class="fa-solid fa-file-lines"></i></div>
						<div class="feed__txt"><h5><?php the_title(); ?></h5><span><?php echo esc_html( get_the_modified_date() ); ?></span></div>
						<a class="feed__act" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Read', 'digistore' ); ?></a>
					</div>
				<?php endwhile; wp_reset_postdata(); else : ?>
				<div class="feed__empty"><div class="feed__txt"><h5><?php esc_html_e( 'No guides found', 'digistore' ); ?></h5><span><?php esc_html_e( 'Try different keywords or open a support ticket.', 'digistore' ); ?></span></div></div>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['wishlist'] ) ) : ?>
	<div class="acc-page<?php echo $active( 'wishlist' ); ?>" id="pg-wishlist">
		<div class="ph"><div><h1><?php esc_html_e( 'My Wishlist', 'digistore' ); ?></h1><p><?php esc_html_e( 'Collections, price-drop alerts, compare and sharing. Prices may change!', 'digistore' ); ?></p></div></div>
		<div id="dswToolbar" role="tablist" aria-label="<?php esc_attr_e( 'Wishlist collections', 'digistore' ); ?>"></div>
		<div id="dswCompare"></div>
		<div class="wgrid" id="accWishGrid">
			<?php
			$wids = digistore_wishlist_ids( $uid );
			if ( empty( $wids ) ) {
				echo '<div class="feed" id="accWishEmpty"><div class="feed__empty"><div class="feed__txt"><h5>' . esc_html__( 'Wishlist is empty', 'digistore' ) . '</h5></div></div></div>';
			} else {
				foreach ( $wids as $pid ) {
					if ( 'product' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
						echo digistore_wishlist_card_html( $pid ); // phpcs:ignore
					}
				}
			}
			?>
		</div>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['tickets'] ) ) : ?>
	<div class="acc-page<?php echo $active( 'tickets' ); ?>" id="pg-tickets">
		<?php
		if ( function_exists( 'digistore_support_render' ) ) {
			do_action( 'digistore_support_render' );
		}
		?>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['refunds'] ) ) : ?>
	<div class="acc-page<?php echo $active( 'refunds' ); ?>" id="pg-refunds">
		<?php do_action( 'digistore_refund_render' ); ?>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['notifications'] ) ) : ?>
	<div class="acc-page<?php echo $active( 'notifications' ); ?>" id="pg-notifications">
		<?php do_action( 'digistore_notify_render' ); ?>
	</div>
	<?php endif; ?>

	<?php if ( isset( $menu['settings'] ) ) :
		$notifs = digistore_notifs( $uid );
		$sessions = WP_Session_Tokens::get_instance( $uid );
		$all_sessions = $sessions->get_all();
		$current_token = wp_get_session_token();
		$current_verifier = '' !== $current_token ? ( function_exists( 'hash' ) ? hash( 'sha256', $current_token ) : sha1( $current_token ) ) : '';
		$customer = function_exists( 'WC' ) ? new WC_Customer( $uid ) : null;
		?>
	<div class="acc-page<?php echo $active( 'settings' ); ?>" id="pg-settings">
		<div class="ph"><div><h1><?php esc_html_e( 'Account Settings', 'digistore' ); ?></h1><p><?php esc_html_e( 'Manage your profile, security, billing and notification preferences.', 'digistore' ); ?></p></div></div>

		<div class="stabs" role="tablist">
			<button type="button" class="stab active" data-st="st-profile" role="tab"><?php esc_html_e( 'Profile', 'digistore' ); ?></button>
			<button type="button" class="stab" data-st="st-security" role="tab"><?php esc_html_e( 'Security', 'digistore' ); ?></button>
			<button type="button" class="stab" data-st="st-billing" role="tab"><?php esc_html_e( 'Billing', 'digistore' ); ?></button>
			<button type="button" class="stab" data-st="st-notifications" role="tab"><?php esc_html_e( 'Notifications', 'digistore' ); ?></button>
		</div>

		<div class="stpanel active" id="st-profile">
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Personal information', 'digistore' ); ?></h3></div>
				<form id="accProfile" style="display:grid;gap:16px">
					<div class="row2">
						<div class="field"><label><?php esc_html_e( 'First name', 'digistore' ); ?></label><input class="input" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>"></div>
						<div class="field"><label><?php esc_html_e( 'Last name', 'digistore' ); ?></label><input class="input" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>"></div>
					</div>
					<div class="field"><label><?php esc_html_e( 'Display name', 'digistore' ); ?></label><input class="input" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>"></div>
					<div class="field"><label><?php esc_html_e( 'Email address', 'digistore' ); ?></label><input class="input" type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>"></div>
					<div class="field"><label><?php esc_html_e( 'Phone', 'digistore' ); ?></label><input class="input" type="tel" name="phone" value="<?php echo esc_attr( get_user_meta( $uid, 'billing_phone', true ) ); ?>"></div>
					<div class="field"><label><?php esc_html_e( 'Bio', 'digistore' ); ?></label><textarea class="input" rows="3" name="bio"><?php echo esc_textarea( get_user_meta( $uid, 'description', true ) ); ?></textarea></div>
					<div><button class="btn btn--brand btn--sm" type="submit"><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Save changes', 'digistore' ); ?></button></div>
				</form>
			</div>
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Profile photo', 'digistore' ); ?></h3></div>
				<div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
					<div id="accAvatarPrev" style="width:80px;height:80px;border-radius:50%;overflow:hidden;background:var(--g-brand);display:grid;place-items:center;color:#fff;font-size:1.8rem;font-weight:700"><?php echo get_avatar( $uid, 160 ); ?></div>
					<div>
						<div style="display:flex;gap:10px;margin-bottom:8px;flex-wrap:wrap"><button type="button" class="btn btn--soft btn--sm" id="accAvatarBtn"><i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( 'Upload photo', 'digistore' ); ?></button><input type="file" id="accAvatarFile" accept="image/jpeg,image/png,image/gif,image/webp" hidden><button type="button" class="btn btn--red btn--sm" id="accAvatarClear"><i class="fa-solid fa-trash"></i> <?php esc_html_e( 'Remove', 'digistore' ); ?></button></div>
						<p style="font-size:.76rem;color:var(--text-3)"><?php esc_html_e( 'Accepted formats: JPG, PNG, GIF, WebP. Max 2MB.', 'digistore' ); ?></p>
					</div>
				</div>
			</div>
		</div>

		<div class="stpanel" id="st-security">
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Change password', 'digistore' ); ?></h3></div>
				<form id="accPassword" style="display:grid;gap:16px;max-width:500px">
					<div class="field"><label><?php esc_html_e( 'Current password', 'digistore' ); ?> <span class="req">*</span></label><input class="input" type="password" name="current" required placeholder="••••••••"></div>
					<div class="field"><label><?php esc_html_e( 'New password', 'digistore' ); ?> <span class="req">*</span></label><input class="input" type="password" name="new" required placeholder="<?php esc_attr_e( 'Minimum 8 characters', 'digistore' ); ?>"></div>
					<div class="field"><label><?php esc_html_e( 'Confirm new password', 'digistore' ); ?> <span class="req">*</span></label><input class="input" type="password" name="confirm" required placeholder="••••••••"></div>
					<div><button class="btn btn--brand btn--sm" type="submit"><i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Update password', 'digistore' ); ?></button></div>
				</form>
			</div>
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Two-factor authentication', 'digistore' ); ?></h3><span class="stat-pill pending"><?php esc_html_e( 'Disabled', 'digistore' ); ?></span></div>
				<p style="font-size:.88rem;margin-bottom:16px"><?php esc_html_e( "Add an extra layer of security. We'll ask for a code from your authenticator app every time you sign in.", 'digistore' ); ?></p>
				<button type="button" class="btn btn--soft btn--sm" data-2fa><i class="fa-solid fa-shield-halved"></i> <?php esc_html_e( 'Enable 2FA', 'digistore' ); ?></button>
			</div>
			<div class="scard">
				<div class="scard__hd">
					<h3><?php esc_html_e( 'Active sessions', 'digistore' ); ?></h3>
					<?php if ( count( $all_sessions ) > 1 ) : ?>
						<button type="button" class="btn btn--ghost btn--xs" data-revoke="all"><?php esc_html_e( 'Sign out all other devices', 'digistore' ); ?></button>
					<?php endif; ?>
				</div>
				<div style="display:grid;gap:12px" id="accSessions">
					<?php foreach ( $all_sessions as $verifier => $sess ) :
						$is_current = ( '' !== $current_verifier && hash_equals( $current_verifier, (string) $verifier ) );
						?>
						<div class="acc-session-row" data-current="<?php echo $is_current ? '1' : '0'; ?>" style="display:flex;justify-content:space-between;align-items:center;padding:12px;border:1px solid var(--line);border-radius:var(--r);gap:14px;flex-wrap:wrap">
							<div><i class="fa-solid fa-desktop" style="color:var(--brand-600);margin-right:8px"></i><b style="font-size:.88rem"><?php echo esc_html( isset( $sess['user_agent'] ) ? wp_strip_all_tags( $sess['user_agent'] ) : __( 'Unknown device', 'digistore' ) ); ?></b><br><span style="font-size:.76rem;color:var(--text-3)"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $sess['login'] ) ); ?><?php echo $is_current ? ' · ' . esc_html__( 'Current session', 'digistore' ) : ''; ?></span></div>
							<?php if ( ! $is_current ) : ?><button type="button" class="btn btn--red btn--xs" data-revoke="<?php echo esc_attr( $verifier ); ?>"><?php esc_html_e( 'Revoke', 'digistore' ); ?></button><?php else : ?><span class="stat-pill completed"><?php esc_html_e( 'Active', 'digistore' ); ?></span><?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="danger-zone">
				<h3><i class="fa-solid fa-triangle-exclamation"></i> <?php esc_html_e( 'Danger zone', 'digistore' ); ?></h3>
				<?php if ( current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ) || is_super_admin( $uid ) ) : ?>
					<p><?php esc_html_e( 'Administrator and Shop Manager accounts cannot be self-deleted from the storefront. Manage administrator accounts from the WordPress Users screen.', 'digistore' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Permanently delete your account and all associated data. This action cannot be undone.', 'digistore' ); ?></p>
					<button type="button" class="btn btn--red btn--sm" id="accDelete" aria-expanded="false" aria-controls="accDeletePanel"><i class="fa-solid fa-trash"></i> <?php esc_html_e( 'Delete my account', 'digistore' ); ?></button>
					<form id="accDeletePanel" hidden style="display:grid;gap:12px;margin-top:16px;max-width:440px;padding:16px;border:1px solid var(--rose-200,#fecdd3);border-radius:var(--r);background:var(--surface)">
						<div class="field">
							<label for="accDeleteWord"><?php esc_html_e( 'Type DELETE to confirm', 'digistore' ); ?> <span class="req">*</span></label>
							<input class="input" type="text" id="accDeleteWord" name="confirm" autocomplete="off" required placeholder="DELETE">
						</div>
						<div class="field">
							<label for="accDeletePass"><?php esc_html_e( 'Current password', 'digistore' ); ?> <span class="req">*</span></label>
							<input class="input" type="password" id="accDeletePass" name="password" autocomplete="current-password" required placeholder="••••••••">
						</div>
						<div style="display:flex;gap:10px;flex-wrap:wrap">
							<button type="submit" class="btn btn--red btn--sm"><i class="fa-solid fa-trash"></i> <?php esc_html_e( 'Confirm permanent deletion', 'digistore' ); ?></button>
							<button type="button" class="btn btn--ghost btn--sm" id="accDeleteCancel"><?php esc_html_e( 'Cancel', 'digistore' ); ?></button>
						</div>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<div class="stpanel" id="st-billing">
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Current plan', 'digistore' ); ?></h3></div>
				<div class="plan-card">
					<div><h4 style="font-size:1.1rem"><?php echo esc_html( get_theme_mod( 'digistore_acc_plan', __( 'Member', 'digistore' ) ) ); ?></h4><p style="font-size:.84rem;color:var(--text-2);margin-top:4px"><?php esc_html_e( 'Unlimited downloads · Priority support · Instant access', 'digistore' ); ?></p></div>
					<div style="text-align:right"><b style="font-family:'Plus Jakarta Sans';font-size:1.6rem;color:var(--text)"><?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $stats['spent'] ) : digistore_format_price( $stats['spent'] ) ); ?></b><br><span style="font-size:.76rem;color:var(--text-3)"><?php echo esc_html( sprintf( __( '%d purchases', 'digistore' ), $stats['orders'] ) ); ?></span></div>
				</div>
			</div>
			<?php if ( function_exists( 'wc_get_endpoint_url' ) ) : ?>
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Payment method', 'digistore' ); ?></h3><a class="btn btn--ghost btn--xs" href="<?php echo esc_url( wc_get_endpoint_url( 'payment-methods' ) ); ?>"><?php esc_html_e( 'Update', 'digistore' ); ?></a></div>
				<div class="pay-card">
					<i class="fa-brands fa-cc-visa" style="font-size:2rem;color:var(--text)"></i>
					<div><b style="font-size:.88rem"><?php esc_html_e( 'Saved cards & wallets', 'digistore' ); ?></b><br><span style="font-size:.76rem;color:var(--text-3)"><?php esc_html_e( 'Managed on the secure WooCommerce payment page.', 'digistore' ); ?></span></div>
					<div style="margin-left:auto;display:flex;gap:8px"><a class="btn btn--ghost btn--xs" href="<?php echo esc_url( wc_get_endpoint_url( 'payment-methods' ) ); ?>"><?php esc_html_e( 'Manage', 'digistore' ); ?></a></div>
				</div>
			</div>
			<?php endif; ?>
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Billing address', 'digistore' ); ?></h3><?php if ( function_exists( 'wc_get_endpoint_url' ) ) : ?><a class="btn btn--ghost btn--xs" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', 'billing' ) ); ?>"><?php esc_html_e( 'Native editor', 'digistore' ); ?></a><?php endif; ?></div>
				<form id="accBilling" style="display:grid;gap:16px;max-width:560px">
					<?php
					$bfields = array( 'billing_first_name' => __( 'First name', 'digistore' ), 'billing_last_name' => __( 'Last name', 'digistore' ), 'billing_company' => __( 'Company', 'digistore' ), 'billing_address_1' => __( 'Address', 'digistore' ), 'billing_city' => __( 'City', 'digistore' ), 'billing_state' => __( 'State', 'digistore' ), 'billing_postcode' => __( 'ZIP', 'digistore' ), 'billing_country' => __( 'Country', 'digistore' ), 'billing_email' => __( 'Email', 'digistore' ), 'billing_phone' => __( 'Phone', 'digistore' ) );
					foreach ( $bfields as $k => $l ) {
						$v = $customer ? call_user_func( array( $customer, 'get_' . $k ) ) : get_user_meta( $uid, $k, true );
						echo '<div class="field"><label>' . esc_html( $l ) . '</label><input class="input" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"></div>';
					}
					?>
					<div><button class="btn btn--brand btn--sm" type="submit"><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Save billing info', 'digistore' ); ?></button></div>
				</form>
			</div>
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Shipping address', 'digistore' ); ?></h3></div>
				<form id="accShipping" style="display:grid;gap:16px;max-width:560px">
					<?php
					$sfields = array( 'shipping_first_name' => __( 'First name', 'digistore' ), 'shipping_last_name' => __( 'Last name', 'digistore' ), 'shipping_company' => __( 'Company', 'digistore' ), 'shipping_address_1' => __( 'Address', 'digistore' ), 'shipping_city' => __( 'City', 'digistore' ), 'shipping_state' => __( 'State', 'digistore' ), 'shipping_postcode' => __( 'ZIP', 'digistore' ), 'shipping_country' => __( 'Country', 'digistore' ) );
					foreach ( $sfields as $k => $l ) {
						$v = $customer ? call_user_func( array( $customer, 'get_' . $k ) ) : get_user_meta( $uid, $k, true );
						echo '<div class="field"><label>' . esc_html( $l ) . '</label><input class="input" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"></div>';
					}
					?>
					<div><button class="btn btn--brand btn--sm" type="submit"><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Save shipping info', 'digistore' ); ?></button></div>
				</form>
			</div>
		</div>

		<div class="stpanel" id="st-notifications">
			<div class="scard">
				<div class="scard__hd"><h3><?php esc_html_e( 'Email notifications', 'digistore' ); ?></h3></div>
				<form id="accNotifs">
					<?php
					$labels = array(
						'order' => array( __( 'Order confirmations', 'digistore' ), __( 'Receipt and download link after each purchase', 'digistore' ) ),
						'updates' => array( __( 'Product updates', 'digistore' ), __( 'Notified when an item you own gets a new version', 'digistore' ) ),
						'replies' => array( __( 'Support replies', 'digistore' ), __( 'Notified when your support ticket receives a reply', 'digistore' ) ),
						'promo' => array( __( 'Promotional offers', 'digistore' ), __( 'Exclusive deals, coupons and sale announcements', 'digistore' ) ),
						'news' => array( __( 'Newsletter', 'digistore' ), __( 'Monthly tips, tutorials and product roundups', 'digistore' ) ),
						'drops' => array( __( 'Wishlist price drops', 'digistore' ), __( 'Get alerted when a wishlist item goes on sale', 'digistore' ) ),
					);
					foreach ( $labels as $k => $l ) : ?>
						<div class="notif-row"><div><h5><?php echo esc_html( $l[0] ); ?></h5><p><?php echo esc_html( $l[1] ); ?></p></div><button type="button" class="toggle<?php echo ! empty( $notifs[ $k ] ) ? ' on' : ''; ?>" data-notif="<?php echo esc_attr( $k ); ?>" role="switch" aria-checked="<?php echo ! empty( $notifs[ $k ] ) ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $l[0] ); ?>"></button></div>
					<?php endforeach; ?>
				</form>
			</div>
		</div>
	</div>
	<?php endif; ?>

</div>
