<?php
/**
 * DigiStore — Admin custom notifications: list / compose / analytics page
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsc_admin_page() {
	if ( ! dsc_can_admin() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}
	global $wpdb;
	$notice = isset( $_GET['dsc_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['dsc_notice'] ) ) : '';
	$view   = absint( $_GET['broadcast'] ?? 0 );
	$edit   = isset( $_GET['edit'] );
	// A literal ?edit=new always means "blank compose", even if a stale
	// ?broadcast=N lingers in the URL (add_query_arg merges current query).
	if ( $edit && 'new' === ( $_GET['edit'] ?? '' ) ) {
		$view = 0;
	}
	$bc     = $view ? dsc_get( $view ) : null;

	$statuses = array( 'draft' => __( 'Draft', 'digistore' ), 'scheduled' => __( 'Scheduled', 'digistore' ), 'sending' => __( 'Sending', 'digistore' ), 'sent' => __( 'Sent', 'digistore' ) );
	$is_form = $edit || ( $bc && in_array( $bc['status'], array( 'draft', 'scheduled' ), true ) && isset( $_GET['compose'] ) );
	?>
	<div class="wrap dsc-admin"><div class="dsc-wrap">
		<div class="dsc-hero">
			<div class="dsc-hero-main">
				<span class="dashicons dashicons-bell"></span>
				<div>
					<h1><?php esc_html_e( 'Notifications', 'digistore' ); ?></h1>
					<p><?php esc_html_e( 'Broadcasts + automated events — one unified customer notification platform.', 'digistore' ); ?></p>
				</div>
			</div>
			<div class="dsc-hero-act">
				<?php if ( ! $is_form ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=digistore-notifications&edit=new' ) ); ?>" class="dsc-btn dsc-btn--white"><span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Create notification', 'digistore' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $notice ) : ?><div class="notice notice-info is-dismissible" style="margin-top:16px"><p><?php echo esc_html( $notice ); ?></p></div><?php endif; ?>

		<?php if ( $bc && ! $edit && ! $is_form ) : dsc_detail( $bc, $statuses ); ?>
		<?php elseif ( $is_form ) : dsc_form( $edit && 'new' !== $edit ? dsc_get( absint( $edit ) ) : $bc ); ?>
		<?php else : dsc_list( $statuses ); ?>
		<?php endif; ?>
	</div></div>
	<?php
}

function dsc_list( $statuses ) {
	global $wpdb;
	$s      = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$status = sanitize_key( $_GET['status'] ?? '' );
	$paged  = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
	$per    = 20;
	$off    = ( $paged - 1 ) * $per;
	$where  = '1=1';
	$params = array();
	if ( '' !== $s ) {
		$where   .= ' AND title LIKE %s';
		$params[] = '%' . $wpdb->esc_like( $s ) . '%';
	}
	if ( '' !== $status ) {
		$where   .= ' AND status = %s';
		$params[] = $status;
	}
	$table = dsc_table();
	$total = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE $where", $params ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $where" ) );
	$rows  = $params
		? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE $where ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $params, array( $per, $off ) ) ), ARRAY_A )
		: $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE $where ORDER BY id DESC LIMIT %d OFFSET %d", array( $per, $off ) ), ARRAY_A );
	$base = admin_url( 'admin.php?page=digistore-notifications' );
	$seg_url = function( $st ) use ( $base, $s ) {
		$args = array();
		if ( '' !== $s ) {
			$args['s'] = $s;
		}
		if ( '' !== $st ) {
			$args['status'] = $st;
		}
		return add_query_arg( $args, $base );
	};
	?>
	<div class="dsc-toolbar">
		<form method="get" class="dsc-search" style="display:contents">
			<input type="hidden" name="page" value="digistore-notifications">
			<?php if ( '' !== $status ) : ?><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>"><?php endif; ?>
			<span class="dsc-search" style="flex:1;min-width:220px">
				<span class="dashicons dashicons-search"></span>
				<input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search broadcasts…', 'digistore' ); ?>">
			</span>
		</form>
		<nav class="dsc-seg" aria-label="<?php esc_attr_e( 'Status', 'digistore' ); ?>">
			<a href="<?php echo esc_url( $seg_url( '' ) ); ?>" class="<?php echo '' === $status ? 'on' : ''; ?>"><?php esc_html_e( 'All', 'digistore' ); ?></a>
			<?php foreach ( $statuses as $k => $l ) : ?><a href="<?php echo esc_url( $seg_url( $k ) ); ?>" class="<?php echo $status === $k ? 'on' : ''; ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?>
		</nav>
	</div>
	<div class="dsc-card"><table class="dsc-table">
		<caption style="text-align:left;padding:10px 14px;color:var(--dsc-muted);font-size:12px"><?php echo esc_html( sprintf( __( 'Showing %1$d of %2$d notifications', 'digistore' ), count( $rows ), $total ) ); ?></caption>
		<thead><tr><th><?php esc_html_e( 'Notification', 'digistore' ); ?></th><th><?php esc_html_e( 'Audience', 'digistore' ); ?></th><th><?php esc_html_e( 'Status', 'digistore' ); ?></th><th><?php esc_html_e( 'Performance', 'digistore' ); ?></th><th><?php esc_html_e( 'Email', 'digistore' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?><tr><td colspan="6"><div class="dsc-empty"><span class="dashicons dashicons-bell"></span><h3><?php esc_html_e( 'No broadcasts yet', 'digistore' ); ?></h3><p><?php esc_html_e( 'Create your first customer notification to get started.', 'digistore' ); ?></p></div></td></tr>
		<?php else : foreach ( $rows as $r ) :
			$st = dsc_stats( absint( $r['id'] ) );
			$tg = $r['target'] ? json_decode( $r['target'], true ) : array();
			$rate = $st['sent'] > 0 ? round( $st['read'] / $st['sent'] * 100 ) : 0;
			?>
			<tr>
				<td><div class="dsc-n-title"><span class="dsc-n-ico"><span class="dashicons dashicons-bell"></span></span><span><b><a href="<?php echo esc_url( add_query_arg( 'broadcast', absint( $r['id'] ), $base ) ); ?>"><?php echo esc_html( $r['title'] ); ?></a></b><small><?php echo esc_html( $r['type'] ); ?> · <?php echo esc_html( mysql2date( get_option( 'date_format' ), $r['created_at'] ) ); ?></small></span></div></td>
				<td><span class="dsc-badge dsc-badge--target"><?php echo esc_html( dsc_target_modes()[ $tg['mode'] ?? 'all' ] ?? ( $tg['mode'] ?? 'all' ) ); ?></span></td>
				<td><span class="dsc-badge dsc-badge--<?php echo esc_attr( $r['status'] ); ?>"><?php echo esc_html( $statuses[ $r['status'] ] ?? $r['status'] ); ?></span><?php if ( 'scheduled' === $r['status'] && $r['scheduled_at'] ) : ?><br><small style="color:var(--dsc-faint)"><?php echo esc_html( $r['scheduled_at'] ); ?></small><?php endif; ?></td>
				<td><b><?php echo esc_html( $st['read'] ); ?></b><span style="color:var(--dsc-faint)"> / <?php echo esc_html( $st['sent'] ); ?></span><div class="dsc-progress"><i style="width:<?php echo esc_attr( $rate ); ?>%"></i></div></td>
				<td><?php echo $r['email'] ? esc_html( sprintf( __( '%d ✓ / %d ✗', 'digistore' ), $st['email_ok'], $st['email_fail'] ) ) : '<span style="color:var(--dsc-faint)">—</span>'; ?></td>
				<td><div class="dsc-row-act">
					<a class="dsc-btn dsc-btn--ghost dsc-btn--sm" href="<?php echo esc_url( add_query_arg( 'broadcast', absint( $r['id'] ), $base ) ); ?>"><?php esc_html_e( 'View', 'digistore' ); ?></a>
					<?php if ( in_array( $r['status'], array( 'draft', 'scheduled' ), true ) ) : ?>
						<a class="dsc-btn dsc-btn--soft dsc-btn--sm" href="<?php echo esc_url( add_query_arg( array( 'broadcast' => absint( $r['id'] ), 'compose' => 1 ), $base ) ); ?>"><?php esc_html_e( 'Edit', 'digistore' ); ?></a>
					<?php endif; ?>
				</div></td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
	<?php
	$pages = max( 1, (int) ceil( $total / $per ) );
	if ( $pages > 1 ) {
		echo '<div class="dsc-pager">';
		echo paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages, 'prev_text' => '&laquo;', 'next_text' => '&raquo;' ) );
		echo '</div>';
	}
	?>
	</div>
	<?php
}

function dsc_form( $bc = null ) {
	$bc = $bc && is_array( $bc ) ? $bc : array();
	$g  = function( $k, $d = '' ) use ( $bc ) { return isset( $bc[ $k ] ) ? $bc[ $k ] : $d; };
	$tg = $g( 'target', array() );
	if ( ! is_array( $tg ) ) {
		$tg = array();
	}
	$types = function_exists( 'dsn_types' ) ? dsn_types() : array();
	$base  = admin_url( 'admin-post.php' );
	$id    = absint( $g( 'id', 0 ) );
	?>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=digistore-notifications' ) ); ?>">&larr; <?php esc_html_e( 'All notifications', 'digistore' ); ?></a></p>
	<h2><?php echo $id ? esc_html__( 'Edit notification', 'digistore' ) : esc_html__( 'New notification', 'digistore' ); ?></h2>
	<form method="post" action="<?php echo esc_url( $base ); ?>" id="dscForm" class="dsc-form">
		<input type="hidden" name="action" value="dsc_admin">
		<input type="hidden" name="dsc_op" value="save" id="dscOp">
		<input type="hidden" name="broadcast_id" value="<?php echo esc_attr( $id ); ?>">
		<?php wp_nonce_field( 'digistore_notify_admin' ); ?>
		<?php if ( $id ) : ?><?php wp_nonce_field( 'digistore_notify_send_' . $id, '_wpnonce_send' ); ?><?php endif; ?>

		<div class="dsc-grid">
			<div class="dsc-main">
				<table class="form-table"><tbody>
					<tr><th><label for="dscTitle"><?php esc_html_e( 'Title', 'digistore' ); ?></label></th>
						<td><input id="dscTitle" type="text" name="title" class="large-text" maxlength="200" required value="<?php echo esc_attr( $g( 'title' ) ); ?>"></td></tr>
					<tr><th><label for="dscMsg"><?php esc_html_e( 'Message', 'digistore' ); ?></label></th>
						<td><textarea id="dscMsg" name="message" rows="5" class="large-text" required><?php echo esc_textarea( $g( 'message' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Variables: {{customer_name}} {{product_name}} {{product_version}} {{order_number}} {{ticket_id}} {{site_name}}', 'digistore' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Call to action', 'digistore' ); ?></th>
						<td><input type="text" name="cta" maxlength="120" value="<?php echo esc_attr( $g( 'cta' ) ); ?>" placeholder="<?php esc_attr_e( 'View', 'digistore' ); ?>" style="width:200px">
						<input type="url" name="action_url" class="regular-text" value="<?php echo esc_attr( $g( 'action_url' ) ); ?>" placeholder="https://…"></td></tr>
					<tr><th><?php esc_html_e( 'Link to…', 'digistore' ); ?></th>
						<td><select name="object_type">
								<?php foreach ( array( '' => '—', 'product' => 'Product', 'order' => 'Order', 'ticket' => 'Ticket', 'download' => 'Download', 'refund' => 'Refund' ) as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'object_type' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="number" name="object_id" min="0" value="<?php echo esc_attr( absint( $g( 'object_id', 0 ) ) ); ?>" placeholder="ID" style="width:100px"></td></tr>
					<tr><th><?php esc_html_e( 'Expires', 'digistore' ); ?></th>
						<td><input type="date" name="expires_at" value="<?php echo esc_attr( $g( 'expires_at' ) ? substr( $g( 'expires_at' ), 0, 10 ) : '' ); ?>">
						<p class="description"><?php esc_html_e( 'Empty = never. Expired notifications disappear from bell and center.', 'digistore' ); ?></p></td></tr>
				</tbody></table>

				<h3><?php esc_html_e( 'Recipients', 'digistore' ); ?></h3>
				<table class="form-table"><tbody>
					<tr><th><label for="dscMode"><?php esc_html_e( 'Send to', 'digistore' ); ?></label></th>
						<td><select id="dscMode" name="spec[mode]">
							<?php foreach ( dsc_target_modes() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $tg['mode'] ?? 'all', $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
						</select>
						<span id="dscCount" class="dsc-count"></span></td></tr>
					<tr class="dsc-tg" data-m="selected"><th><?php esc_html_e( 'Customers', 'digistore' ); ?></th>
						<td><input type="search" id="dscUserSearch" placeholder="<?php esc_attr_e( 'Search name or email…', 'digistore' ); ?>" autocomplete="off"><div id="dscUserHits"></div>
							<div id="dscPicked">
								<?php foreach ( (array) ( $tg['user_ids'] ?? array() ) as $uid ) : $u = get_userdata( $uid ); if ( ! $u ) continue; ?>
									<span class="dsc-pill" data-id="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $u->display_name ); ?> <button type="button" aria-label="×">×</button><input type="hidden" name="spec[user_ids][]" value="<?php echo esc_attr( $uid ); ?>"></span>
								<?php endforeach; ?>
							</div></td></tr>
					<tr class="dsc-tg" data-m="role"><th><?php esc_html_e( 'Role', 'digistore' ); ?></th>
						<td><select name="spec[role]"><?php foreach ( wp_roles()->roles as $rk => $rd ) : ?><option value="<?php echo esc_attr( $rk ); ?>" <?php selected( $tg['role'] ?? 'customer', $rk ); ?>><?php echo esc_html( $rd['name'] ); ?></option><?php endforeach; ?></select></td></tr>
					<tr class="dsc-tg" data-m="product purchased"><th><?php esc_html_e( 'Product', 'digistore' ); ?></th>
						<td><input type="search" id="dscProductSearch" placeholder="<?php esc_attr_e( 'Search product name or ID…', 'digistore' ); ?>" autocomplete="off">
							<div id="dscProductHits"></div>
							<div id="dscProductPicked">
								<?php
								$ppid = absint( $tg['product_id'] ?? 0 );
								if ( $ppid && 'product' === get_post_type( $ppid ) ) :
									$pp = function_exists( 'wc_get_product' ) ? wc_get_product( $ppid ) : null;
									?>
									<span class="dsc-pill dsc-product-pill" data-id="<?php echo esc_attr( $ppid ); ?>"><?php echo esc_html( ( $pp ? $pp->get_name() : get_the_title( $ppid ) ) . ' (#' . $ppid . ')' ); ?> <button type="button" aria-label="×">×</button></span>
								<?php endif; ?>
							</div>
							<input type="hidden" name="spec[product_id]" id="dscProductId" value="<?php echo esc_attr( $ppid ); ?>"></td></tr>
					<tr class="dsc-tg" data-m="order_status"><th><?php esc_html_e( 'Order status', 'digistore' ); ?></th>
						<td><select name="spec[order_status]">
							<?php $sts = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array( 'wc-completed' => 'Completed' ); foreach ( $sts as $k => $l ) : $sk = preg_replace( '/^wc-/', '', $k ); ?>
								<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $tg['order_status'] ?? 'completed', $sk ); ?>><?php echo esc_html( $l ); ?></option>
							<?php endforeach; ?>
						</select></td></tr>
					<tr class="dsc-tg" data-m="plan"><th><?php esc_html_e( 'Plan', 'digistore' ); ?></th>
						<td>
							<?php $plans = function_exists( 'dsc_plan_values' ) ? dsc_plan_values() : array(); ?>
							<?php if ( $plans ) : ?>
								<select name="spec[plan]">
									<option value=""><?php esc_html_e( '— Select plan —', 'digistore' ); ?></option>
									<?php foreach ( $plans as $plan ) : ?>
										<option value="<?php echo esc_attr( $plan ); ?>" <?php selected( $tg['plan'] ?? '', $plan ); ?>><?php echo esc_html( $plan ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<input type="text" name="spec[plan]" value="<?php echo esc_attr( $tg['plan'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Plan name (matches digistore_plan user meta)', 'digistore' ); ?>">
								<p class="description"><?php esc_html_e( 'No plans stored yet — type the plan name.', 'digistore' ); ?></p>
							<?php endif; ?>
						</td></tr>
					<tr class="dsc-tg" data-m="selected role product purchased order_status plan all"><th><?php esc_html_e( 'Related ticket', 'digistore' ); ?></th>
						<td><input type="number" name="spec[ticket_id]" min="0" value="<?php echo esc_attr( absint( $tg['ticket_id'] ?? 0 ) ); ?>" placeholder="<?php esc_attr_e( 'Optional, for {{ticket_id}}', 'digistore' ); ?>"></td></tr>
				</tbody></table>
			</div>

			<div class="dsc-side">
				<div class="postbox"><div class="postbox-header"><h2><?php esc_html_e( 'Publish', 'digistore' ); ?></h2></div><div class="inside">
					<p><label><?php esc_html_e( 'Type', 'digistore' ); ?><br><select name="type">
						<?php foreach ( $types as $k => $d ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'type', 'announcement' ), $k ); ?>><?php echo esc_html( $d['label'] ); ?></option><?php endforeach; ?>
					</select></label></p>
					<p><label><?php esc_html_e( 'Icon (FA class, optional)', 'digistore' ); ?><br><input type="text" name="icon" value="<?php echo esc_attr( $g( 'icon' ) ); ?>" placeholder="fa-solid fa-bullhorn"></label></p>
					<p><label><?php esc_html_e( 'Priority', 'digistore' ); ?><br><select name="priority">
						<?php foreach ( array( 'normal' => __( 'Normal', 'digistore' ), 'important' => __( 'Important', 'digistore' ), 'urgent' => __( 'Urgent', 'digistore' ) ) as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'priority', 'normal' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select></label></p>
					<p><label><input type="checkbox" name="email" value="1" <?php checked( (int) $g( 'email', 0 ), 1 ); ?>> <?php esc_html_e( 'Also send email (respects preferences)', 'digistore' ); ?></label></p>
					<p><label><?php esc_html_e( 'Schedule for', 'digistore' ); ?><br><input type="datetime-local" name="scheduled_at" value="<?php echo esc_attr( $g( 'scheduled_at' ) ? gmdate( 'Y-m-d\TH:i', strtotime( $g( 'scheduled_at' ) ) ) : '' ); ?>"></label></p>
					<p class="dsc-actions">
						<button type="submit" class="button"><?php esc_html_e( 'Save draft', 'digistore' ); ?></button>
						<button type="button" class="button button-secondary" id="dscPreviewBtn"><?php esc_html_e( 'Preview', 'digistore' ); ?></button>
						<?php if ( $id ) : ?><button type="button" class="button button-secondary" id="dscTestBtn"><?php esc_html_e( 'Send test to me', 'digistore' ); ?></button><?php endif; ?>
					</p>
					<?php if ( $id && in_array( $g( 'status' ), array( 'draft', 'scheduled' ), true ) ) : ?>
						<p class="dsc-actions">
							<button type="submit" class="button button-primary" id="dscSendBtn"><?php esc_html_e( 'Send now', 'digistore' ); ?></button>
							<button type="submit" class="button" id="dscSchedBtn"><?php esc_html_e( 'Schedule', 'digistore' ); ?></button>
						</p>
					<?php endif; ?>
				</div></div>
				<div class="postbox"><div class="postbox-header"><h2><?php esc_html_e( 'Preview', 'digistore' ); ?></h2></div><div class="inside" id="dscPreview"><p class="description"><?php esc_html_e( 'Click Preview to see the customer view with sample data.', 'digistore' ); ?></p></div></div>
			</div>
		</div>
	</form>
	<?php
}

function dsc_detail( $bc, $statuses ) {
	$base  = admin_url( 'admin.php?page=digistore-notifications' );
	$id    = absint( $bc['id'] );
	$st    = dsc_stats( $id );
	$funnel = array(
		__( 'Recipients', 'digistore' ) => $st['recipients'],
		__( 'Sent / delivered', 'digistore' ) => $st['sent'],
		__( 'Read', 'digistore' ) => $st['read'],
		__( 'Unread', 'digistore' ) => $st['unread'],
		__( 'Email sent', 'digistore' ) => $st['email_ok'],
		__( 'Email failed', 'digistore' ) => $st['email_fail'],
	);
	?>
	<a class="dsc-back" href="<?php echo esc_url( $base ); ?>">← <?php esc_html_e( 'All notifications', 'digistore' ); ?></a>
	<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:4px">
		<h2 style="margin:0;font-size:20px"><?php echo esc_html( $bc['title'] ); ?></h2>
		<span class="dsc-badge dsc-badge--<?php echo esc_attr( $bc['status'] ); ?>"><?php echo esc_html( $statuses[ $bc['status'] ] ?? $bc['status'] ); ?></span>
		<span class="dsc-badge dsc-badge--target"><?php echo esc_html( $bc['type'] ); ?></span>
	</div>
	<p style="color:var(--dsc-muted);margin:0 0 4px">
	<?php if ( $bc['scheduled_at'] ) : ?><?php echo esc_html( sprintf( __( 'Scheduled for %s', 'digistore' ), $bc['scheduled_at'] ) ); ?><?php endif; ?></p>

	<div class="dsc-funnel">
		<?php foreach ( $funnel as $label => $val ) : ?>
			<div class="dsc-fstep"><strong><?php echo esc_html( $val ); ?></strong><span><?php echo esc_html( $label ); ?></span></div>
		<?php endforeach; ?>
	</div>

	<div class="dsc-detail-grid">
		<div class="dsc-card"><div class="dsc-card-hd"><span class="dashicons dashicons-format-aside"></span><h3><?php esc_html_e( 'Content', 'digistore' ); ?></h3></div><div class="dsc-card-bd">
			<div class="dsc-msg"><?php echo wp_kses_post( wpautop( $bc['message'] ) ); ?></div>
			<hr class="dsc-divider">
			<dl class="dsc-meta-list">
				<div><dt><?php esc_html_e( 'Button', 'digistore' ); ?></dt><dd><?php echo esc_html( ( $bc['cta'] ?: __( 'View', 'digistore' ) ) . ( $bc['action_url'] ? ' → ' . $bc['action_url'] : '' ) ); ?></dd></div>
				<?php if ( $bc['expires_at'] ) : ?><div><dt><?php esc_html_e( 'Expires', 'digistore' ); ?></dt><dd><?php echo esc_html( $bc['expires_at'] ); ?></dd></div><?php endif; ?>
				<?php if ( $bc['object_type'] ) : ?><div><dt><?php esc_html_e( 'Linked', 'digistore' ); ?></dt><dd><?php echo esc_html( $bc['object_type'] . ' #' . $bc['object_id'] ); ?></dd></div><?php endif; ?>
			</dl>
		</div></div>
		<div class="dsc-card"><div class="dsc-card-hd"><span class="dashicons dashicons-admin-tools"></span><h3><?php esc_html_e( 'Actions', 'digistore' ); ?></h3></div><div class="dsc-card-bd">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dsc_admin">
				<input type="hidden" name="broadcast_id" value="<?php echo esc_attr( $id ); ?>">
				<?php wp_nonce_field( 'digistore_notify_admin' ); ?>
				<?php if ( in_array( $bc['status'], array( 'draft', 'scheduled' ), true ) ) : ?>
					<?php wp_nonce_field( 'digistore_notify_send_' . $id, '_wpnonce_send' ); ?>
					<p><button type="submit" class="dsc-btn dsc-btn--brand" name="dsc_op" value="send" onclick="return confirm('<?php echo esc_js( __( 'Send this notification now?', 'digistore' ) ); ?>')"><?php esc_html_e( 'Send now', 'digistore' ); ?></button></p>
					<p><a class="dsc-btn dsc-btn--ghost" href="<?php echo esc_url( add_query_arg( array( 'broadcast' => $id, 'compose' => 1 ), $base ) ); ?>"><?php esc_html_e( 'Edit', 'digistore' ); ?></a></p>
					<?php if ( 'scheduled' === $bc['status'] ) : ?>
						<p><button type="submit" class="dsc-btn dsc-btn--ghost" name="dsc_op" value="unschedule"><?php esc_html_e( 'Cancel schedule', 'digistore' ); ?></button></p>
					<?php endif; ?>
				<?php endif; ?>
				<hr class="dsc-divider">
				<div class="dsc-actions">
					<button type="submit" class="dsc-btn dsc-btn--soft dsc-btn--sm" name="dsc_op" value="test"><?php esc_html_e( 'Test to me', 'digistore' ); ?></button>
					<button type="submit" class="dsc-btn dsc-btn--ghost dsc-btn--sm" name="dsc_op" value="duplicate"><?php esc_html_e( 'Duplicate', 'digistore' ); ?></button>
					<button type="submit" class="dsc-btn dsc-btn--danger-ghost dsc-btn--sm" name="dsc_op" value="delete" onclick="return confirm('<?php echo esc_js( __( 'Delete this broadcast record? Delivered notifications are kept.', 'digistore' ) ); ?>')"><?php esc_html_e( 'Delete', 'digistore' ); ?></button>
				</div>
			</form>
		</div></div>
	</div>

	<div class="dsc-card dsc-section"><div class="dsc-card-hd"><span class="dashicons dashicons-backup"></span><h3><?php esc_html_e( 'Activity', 'digistore' ); ?></h3></div>
	<div class="dsc-card-bd">
		<?php
		$hist = array();
		if ( ! empty( $bc['history'] ) ) {
			$decoded = json_decode( $bc['history'], true );
			if ( is_array( $decoded ) ) {
				$hist = $decoded;
			}
		}
		if ( ! $hist ) :
			?>
			<p style="color:var(--dsc-faint);margin:0"><?php esc_html_e( 'No admin activity recorded yet.', 'digistore' ); ?></p>
		<?php else : ?>
			<ul style="margin:0;padding:0;list-style:none;display:grid;gap:8px">
			<?php foreach ( array_reverse( $hist ) as $ev ) : ?>
				<li style="display:flex;gap:10px;align-items:baseline;font-size:13px">
					<span style="color:var(--dsc-faint);white-space:nowrap"><?php echo esc_html( $ev['t'] ?? '' ); ?></span>
					<span><b><?php echo esc_html( $ev['by'] ?? '' ); ?></b> · <?php echo esc_html( $ev['a'] ?? '' ); ?><?php if ( ! empty( $ev['d'] ) ) : ?> <span style="color:var(--dsc-muted)">(<?php echo esc_html( $ev['d'] ); ?>)</span><?php endif; ?></span>
				</li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div></div>

	<div class="dsc-card dsc-section"><div class="dsc-card-hd"><span class="dashicons dashicons-groups"></span><h3><?php esc_html_e( 'Recipients', 'digistore' ); ?></h3></div>
	<?php
	global $wpdb;
	$rf    = sanitize_key( $_GET['rf'] ?? '' );
	$rs    = sanitize_text_field( wp_unslash( $_GET['rs'] ?? '' ) );
	$table = dsn_table();
	$where = 'n.broadcast_id = %d';
	$params = array( $id );
	if ( 'read' === $rf ) {
		$where .= ' AND n.is_read = 1';
	} elseif ( 'unread' === $rf ) {
		$where .= ' AND n.is_read = 0';
	}
	if ( '' !== $rs ) {
		$where .= ' AND (u.display_name LIKE %s OR u.user_email LIKE %s)';
		$like = '%' . $wpdb->esc_like( $rs ) . '%';
		$params[] = $like;
		$params[] = $like;
	}
	$params[] = 50;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT n.*, u.display_name, u.user_email FROM $table n LEFT JOIN {$wpdb->users} u ON u.ID = n.customer_id WHERE $where ORDER BY n.id DESC LIMIT %d", $params ), ARRAY_A );
	?>
	<div class="dsc-card-bd" style="padding-bottom:0">
	<form method="get" class="dsc-toolbar" style="margin:0 0 12px;box-shadow:none;border:0;padding:0">
		<input type="hidden" name="page" value="digistore-notifications">
		<input type="hidden" name="broadcast" value="<?php echo esc_attr( $id ); ?>">
		<span class="dsc-search"><span class="dashicons dashicons-search"></span><input type="search" name="rs" value="<?php echo esc_attr( $rs ); ?>" placeholder="<?php esc_attr_e( 'Name or email…', 'digistore' ); ?>"></span>
		<nav class="dsc-seg">
			<a href="<?php echo esc_url( add_query_arg( array( 'rs' => $rs ) ) ); ?>" class="<?php echo '' === $rf ? 'on' : ''; ?>"><?php esc_html_e( 'All', 'digistore' ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( array( 'rs' => $rs, 'rf' => 'read' ) ) ); ?>" class="<?php echo 'read' === $rf ? 'on' : ''; ?>"><?php esc_html_e( 'Read', 'digistore' ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( array( 'rs' => $rs, 'rf' => 'unread' ) ) ); ?>" class="<?php echo 'unread' === $rf ? 'on' : ''; ?>"><?php esc_html_e( 'Unread', 'digistore' ); ?></a>
		</nav>
	</form>
	</div>
	<table class="dsc-table">
		<thead><tr><th><?php esc_html_e( 'Customer', 'digistore' ); ?></th><th><?php esc_html_e( 'State', 'digistore' ); ?></th><th><?php esc_html_e( 'Email', 'digistore' ); ?></th><th><?php esc_html_e( 'Sent', 'digistore' ); ?></th></tr></thead>
		<tbody>
			<?php if ( ! $rows ) : ?><tr><td colspan="4"><div class="dsc-empty"><span class="dashicons dashicons-groups"></span><h3><?php esc_html_e( 'No deliveries yet', 'digistore' ); ?></h3></div></td></tr>
			<?php else : foreach ( $rows as $r ) : ?>
				<tr><td><div class="dsc-n-title"><span class="dsc-n-ico"><?php echo esc_html( mb_strtoupper( mb_substr( $r['display_name'] ?: 'U', 0, 1 ) ) ); ?></span><span><b><?php echo esc_html( $r['display_name'] ?: sprintf( __( 'User #%d', 'digistore' ), absint( $r['customer_id'] ) ) ); ?></b><small><?php echo esc_html( $r['user_email'] ?? '' ); ?></small></span></div></td>
				<td><?php echo $r['is_read'] ? '<span class="dsc-badge dsc-badge--sent">' . esc_html__( 'Read', 'digistore' ) . '</span>' : '<span class="dsc-badge dsc-badge--draft">' . esc_html__( 'Unread', 'digistore' ) . '</span>'; ?></td>
				<td><?php echo $r['email_sent'] ? '<span class="dsc-badge dsc-badge--sent">' . esc_html__( 'Sent', 'digistore' ) . '</span>' : '<span style="color:var(--dsc-faint)">—</span>'; ?></td>
				<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $r['created_at'] ) ); ?></td></tr>
			<?php endforeach; endif; ?>
		</tbody>
	</table>
	</div>
	<?php
}
