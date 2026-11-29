<?php
/**
 * DigiStore — Notification Center: header bell + dropdown
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsn_account_url( $args = array() ) {
	$base = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	return add_query_arg( array_merge( array( 'acc' => 'notifications' ), $args ), $base );
}

function dsn_bell() {
	if ( ! dsn_is_enabled() || ! is_user_logged_in() || ! get_theme_mod( 'dsn_show_bell', true ) ) {
		return;
	}
	$uid    = get_current_user_id();
	$unread = dsn_unread_count( $uid );
	$limit  = max( 3, min( 10, (int) get_theme_mod( 'dsn_dropdown_limit', 5 ) ) );
	$recent = dsn_list( $uid, 1, $limit );
	?>
	<div class="dsn-bell-wrap" id="dsnBellWrap">
		<button type="button" class="icon-btn dsn-bell" id="dsnBell" aria-label="<?php esc_attr_e( 'Notifications', 'digistore' ); ?>" aria-haspopup="true" aria-expanded="false">
			<i class="fa-solid fa-bell" aria-hidden="true"></i>
			<?php if ( $unread > 0 ) : ?><span class="badge-dot dsn-count" id="dsnCount"><?php echo esc_html( $unread > 99 ? '99+' : $unread ); ?></span><?php endif; ?>
		</button>
		<div class="dsn-drop" id="dsnDrop" role="menu" aria-hidden="true">
			<div class="dsn-drop-hd">
				<strong><?php esc_html_e( 'Notifications', 'digistore' ); ?></strong>
				<button type="button" class="dsn-link" id="dsnReadAll"><?php esc_html_e( 'Mark all read', 'digistore' ); ?></button>
			</div>
			<div class="dsn-drop-list" id="dsnDropList">
				<?php if ( empty( $recent['notes'] ) ) : ?>
					<p class="dsn-drop-empty"><?php esc_html_e( 'You are all caught up.', 'digistore' ); ?></p>
				<?php else : foreach ( $recent['notes'] as $n ) : ?>
					<a class="dsn-drop-item<?php echo $n['is_read'] ? '' : ' unread'; ?>" href="<?php echo esc_url( $n['action_url'] ? $n['action_url'] : dsn_account_url( array( 'note' => (int) $n['id'] ) ) ); ?>" data-note="<?php echo esc_attr( $n['id'] ); ?>">
						<i class="<?php echo esc_attr( dsn_icon_for( $n ) ); ?>"></i>
						<span><b><?php echo esc_html( $n['title'] ); ?></b><small><?php echo esc_html( dsn_time_ago( $n['created_at'] ) ); ?></small></span>
					</a>
				<?php endforeach; endif; ?>
			</div>
			<a class="dsn-drop-ft" href="<?php echo esc_url( dsn_account_url() ); ?>"><?php esc_html_e( 'View all notifications', 'digistore' ); ?></a>
		</div>
	</div>
	<?php
}
