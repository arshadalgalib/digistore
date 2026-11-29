<?php
/**
 * Template part: My Account sidebar (dynamic profile + menu builder).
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
$menu = digistore_account_menu_items();
$stats = digistore_customer_stats( $user->ID );
$badges = array(
	'downloads' => $stats['downloads'],
	'wishlist'  => $stats['wishlist'],
	'tickets'   => $stats['tickets'],
	'refunds'   => function_exists( 'dsr_open_count' ) ? dsr_open_count( $user->ID ) : 0,
	'notifications' => function_exists( 'dsn_unread_count' ) ? dsn_unread_count( $user->ID ) : 0,
);
$plan = trim( (string) get_theme_mod( 'digistore_acc_plan', __( 'Member', 'digistore' ) ) );
$current = isset( $_GET['acc'] ) ? sanitize_key( $_GET['acc'] ) : 'dashboard';
if ( ! isset( $menu[ $current ] ) ) {
	$keys = array_keys( $menu );
	$current = $keys ? $keys[0] : 'dashboard';
}
$logout_label = trim( (string) get_theme_mod( 'digistore_acc_logout', __( 'Sign out', 'digistore' ) ) );
$initials = strtoupper( implode( '', array_filter( array_map( function( $p ) { return isset( $p[0] ) ? $p[0] : ''; }, preg_split( '/\s+/', trim( (string) $user->display_name ) ) ) ) ) );
if ( '' === $initials ) {
	$initials = strtoupper( substr( (string) $user->user_login, 0, 2 ) );
} else {
	$initials = substr( $initials, 0, 2 );
}
$avatar = get_avatar( $user->ID, 164 );
$has_avatar_img = $avatar && false !== strpos( $avatar, '<img' );
?>
<aside class="side" id="accSide">
	<div class="side__profile">
		<div class="side__av"><?php echo $has_avatar_img ? $avatar : esc_html( $initials ); // phpcs:ignore ?><span class="online"></span></div>
		<h4 class="side__name"><?php echo esc_html( $user->display_name ); ?></h4>
		<p class="side__email"><?php echo esc_html( $user->user_email ); ?></p>
		<?php if ( '' !== $plan ) : ?><span class="side__plan"><i class="fa-solid fa-gem"></i> <?php echo esc_html( $plan ); ?></span><?php endif; ?>
	</div>

	<nav class="side__menu" aria-label="<?php esc_attr_e( 'Account navigation', 'digistore' ); ?>" id="accMenu">
		<?php
		$last_group = null;
		foreach ( $menu as $id => $item ) :
			if ( $item['group'] !== $last_group ) {
				$last_group = $item['group'];
				echo '<p class="side__label">' . esc_html( $last_group ) . '</p>';
			}
			$badge = isset( $item['badge'], $badges[ $item['badge'] ] ) && $badges[ $item['badge'] ] > 0 ? $badges[ $item['badge'] ] : 0;
			$badge_class = 'tickets' === ( $item['badge'] ?? '' ) ? 'cnt amber' : 'cnt';
			?>
			<a class="side__link<?php echo $current === $id ? ' active' : ''; ?>" data-page="<?php echo esc_attr( $id ); ?>" href="#<?php echo esc_attr( $id ); ?>">
				<i class="<?php echo esc_attr( $item['icon'] ); ?>"></i> <?php echo esc_html( $item['label'] ); ?>
				<?php if ( $badge ) : ?><span class="<?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="side__bottom">
		<a class="btn btn--ghost btn--sm btn--block" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><i class="fa-solid fa-right-from-bracket"></i> <?php echo esc_html( $logout_label ); ?></a>
	</div>
</aside>
