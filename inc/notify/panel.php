<?php
/**
 * DigiStore — Notification Center: My Account panel
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id = get_current_user_id();
if ( ! $user_id ) {
	echo '<div class="dsn"><p class="dsn-error">' . esc_html__( 'Please log in to view your notifications.', 'digistore' ) . '</p></div>';
	return;
}

$filter = sanitize_key( $_GET['ntf_type'] ?? '' );
if ( 'unread' !== $filter && '' !== $filter && ! array_key_exists( $filter, dsn_types() ) ) {
	$filter = '';
}
$page   = max( 1, (int) ( $_GET['ntf_page'] ?? 1 ) );
$result = dsn_list( $user_id, $page, 15, $filter );
$types  = dsn_types();

// Preferences form.
$prefs = dsn_prefs( $user_id );
if ( isset( $_GET['note'] ) ) {
	dsn_mark_read( absint( $_GET['note'] ), $user_id );
	$result = dsn_list( $user_id, $page, 15, $filter );
}
?>
<div class="dsn" data-nonce="<?php echo esc_attr( wp_create_nonce( DSN_NONCE ) ); ?>">
	<div class="dsn-header">
		<div>
			<p class="dsn-eyebrow"><?php esc_html_e( 'My Account', 'digistore' ); ?></p>
			<h2><?php esc_html_e( 'Notification Center', 'digistore' ); ?></h2>
			<p class="dsn-subtitle"><?php echo esc_html( sprintf( _n( '%d unread', '%d unread', $result['unread'], 'digistore' ), $result['unread'] ) ); ?></p>
		</div>
		<button type="button" class="button" id="dsnReadAllPage"><?php esc_html_e( 'Mark all as read', 'digistore' ); ?></button>
	</div>

	<form method="get" class="dsn-filters">
		<input type="hidden" name="acc" value="notifications">
		<select name="ntf_type" aria-label="<?php esc_attr_e( 'Type', 'digistore' ); ?>">
			<option value=""><?php esc_html_e( 'All types', 'digistore' ); ?></option>
			<option value="unread" <?php selected( $filter, 'unread' ); ?>><?php esc_html_e( 'Unread only', 'digistore' ); ?></option>
			<?php foreach ( $types as $key => $def ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filter, $key ); ?>><?php echo esc_html( $def['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button"><?php esc_html_e( 'Filter', 'digistore' ); ?></button>
	</form>

	<?php if ( empty( $result['notes'] ) ) : ?>
		<div class="dsn-empty"><h3><?php esc_html_e( 'No notifications', 'digistore' ); ?></h3><p><?php esc_html_e( 'Order updates, replies, refunds and product news will appear here.', 'digistore' ); ?></p></div>
	<?php else : ?>
		<ul class="dsn-list" id="dsnList">
			<?php foreach ( $result['notes'] as $n ) : ?>
				<li class="dsn-item<?php echo $n['is_read'] ? '' : ' unread'; ?>" data-note="<?php echo esc_attr( $n['id'] ); ?>">
					<span class="dsn-ico"><i class="<?php echo esc_attr( dsn_icon_for( $n ) ); ?>"></i></span>
					<div class="dsn-body">
						<b><?php echo esc_html( $n['title'] ); ?></b>
						<?php if ( '' !== trim( (string) $n['message'] ) ) : ?><p><?php echo esc_html( $n['message'] ); ?></p><?php endif; ?>
						<small><?php echo esc_html( dsn_type_label( $n['type'] ) ); ?> · <?php echo esc_html( dsn_time_ago( $n['created_at'] ) ); ?></small>
					</div>
					<div class="dsn-act">
						<?php if ( $n['action_url'] ) : ?><a class="button button--xs btn btn--xs btn--ghost" href="<?php echo esc_url( $n['action_url'] ); ?>"><?php echo esc_html( dsn_cta_for( $n ) ); ?></a><?php endif; ?>
						<?php if ( ! $n['is_read'] ) : ?><button type="button" class="button button--xs dsn-read" data-note="<?php echo esc_attr( $n['id'] ); ?>"><?php esc_html_e( 'Read', 'digistore' ); ?></button><?php endif; ?>
						<button type="button" class="button button--xs dsn-del" data-note="<?php echo esc_attr( $n['id'] ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'digistore' ); ?>">×</button>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $result['pages'] > 1 ) : ?>
			<nav class="dsn-pagination" aria-label="<?php esc_attr_e( 'Notification pages', 'digistore' ); ?>">
				<?php
				echo paginate_links(
					array(
						'base'      => add_query_arg( array( 'acc' => 'notifications', 'ntf_type' => $filter, 'ntf_page' => '%#%' ) ),
						'format'    => '',
						'current'   => $page,
						'total'     => $result['pages'],
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'type'      => 'list',
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>

	<div class="dsn-prefs">
		<h3><?php esc_html_e( 'Notification preferences', 'digistore' ); ?></h3>
		<form id="dsnPrefsForm">
			<?php foreach ( $types as $key => $def ) : ?>
				<div class="dsn-pref-row">
					<span><i class="<?php echo esc_attr( $def['icon'] ); ?>"></i> <?php echo esc_html( $def['label'] ); ?></span>
					<label><input type="checkbox" name="prefs[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $prefs[ $key ] ) ); ?>> <?php esc_html_e( 'Notify', 'digistore' ); ?></label>
					<?php if ( ! empty( $def['email'] ) ) : ?>
						<label><input type="checkbox" name="prefs[<?php echo esc_attr( $key ); ?>_email]" value="1" <?php checked( ! empty( $prefs[ $key . '_email' ] ) ); ?>> <?php esc_html_e( 'Email', 'digistore' ); ?></label>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save preferences', 'digistore' ); ?></button>
		</form>
	</div>
</div>
