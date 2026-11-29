<?php
/**
 * DigiStore Contact Message Inbox.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DIGISTORE_CONTACT_DB_OPTION', 'digistore_contact_db_version' );
define( 'DIGISTORE_CONTACT_DB_VERSION', '1.0.1' );

function digistore_contact_table() {
	global $wpdb;
	return $wpdb->prefix . 'digistore_contact_messages';
}

function digistore_contact_install_schema() {
	global $wpdb;

	$table   = digistore_contact_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		reference varchar(40) NOT NULL,
		submission_key varchar(64) NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		first_name varchar(120) NOT NULL DEFAULT '',
		last_name varchar(120) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		phone varchar(50) NOT NULL DEFAULT '',
		subject_key varchar(50) NOT NULL DEFAULT '',
		subject_label varchar(190) NOT NULL DEFAULT '',
		message longtext NOT NULL,
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		order_ref varchar(120) NOT NULL DEFAULT '',
		product_id bigint(20) unsigned NOT NULL DEFAULT 0,
		page_url text NULL,
		ticket_id bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'new',
		mail_status varchar(20) NOT NULL DEFAULT 'pending',
		admin_notes longtext NULL,
		consent tinyint(1) NOT NULL DEFAULT 0,
		consent_at datetime NULL,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		read_at datetime NULL,
		replied_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY reference (reference),
		KEY submission_key (submission_key),
		KEY email (email),
		KEY subject_key (subject_key),
		KEY status (status),
		KEY created_at (created_at),
		KEY order_id (order_id),
		KEY ticket_id (ticket_id)
	) {$charset};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	// Upgrade 1.0.0 → 1.0.1: drop legacy UNIQUE constraint on submission_key so identical repeat inquiries after 10 minutes do not fail with MySQL 1062.
	$idx = $wpdb->get_row( "SHOW INDEX FROM {$table} WHERE Key_name = 'submission_key' AND Non_unique = 0" );
	if ( $idx ) {
		$wpdb->query( "ALTER TABLE {$table} DROP INDEX submission_key, ADD KEY submission_key (submission_key)" );
	}
	update_option( DIGISTORE_CONTACT_DB_OPTION, DIGISTORE_CONTACT_DB_VERSION );
}

function digistore_contact_maybe_install_schema() {
	if ( get_option( DIGISTORE_CONTACT_DB_OPTION ) !== DIGISTORE_CONTACT_DB_VERSION ) {
		digistore_contact_install_schema();
	}
}
add_action( 'init', 'digistore_contact_maybe_install_schema', 6 );
add_action( 'after_switch_theme', 'digistore_contact_install_schema' );

function digistore_contact_generate_reference() {
	do {
		$reference = 'MSG-' . strtoupper( wp_generate_password( 10, false, false ) );
	} while ( ! digistore_contact_reference_is_available( $reference ) );
	return $reference;
}

function digistore_contact_reference_is_available( $reference ) {
	global $wpdb;
	$table = digistore_contact_table();
	return 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE reference = %s", $reference ) );
}

function digistore_contact_duplicate( $submission_key ) {
	global $wpdb;
	$table = digistore_contact_table();
	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE submission_key = %s AND created_at >= %s ORDER BY id DESC LIMIT 1",
			$submission_key,
			gmdate( 'Y-m-d H:i:s', time() - 10 * MINUTE_IN_SECONDS )
		),
		ARRAY_A
	);
	if ( $row ) {
		$row['_existing'] = true;
	}
	return $row ?: false;
}

function digistore_contact_submission_key( $data ) {
	$payload = implode(
		"|",
		array(
			(int) get_current_user_id(),
			$data['email'],
			$data['subject'],
			$data['order_id'],
			$data['product_id'],
			$data['message'],
		)
	);
	return hash( 'sha256', $payload );
}

function digistore_contact_store( $data ) {
	global $wpdb;

	$now = current_time( 'mysql', true );
	$row = array(
		'reference'      => digistore_contact_generate_reference(),
		'submission_key' => digistore_contact_submission_key( $data ),
		'user_id'        => get_current_user_id(),
		'first_name'     => $data['first_name'],
		'last_name'      => $data['last_name'],
		'email'          => $data['email'],
		'phone'          => $data['phone'],
		'subject_key'    => $data['subject'],
		'subject_label'  => $data['subject_label'],
		'message'        => $data['message'],
		'order_id'       => $data['order_id'],
		'order_ref'      => $data['order_ref'],
		'product_id'     => $data['product_id'],
		'page_url'       => $data['page_url'],
		'ticket_id'      => 0,
		'status'         => 'new',
		'mail_status'    => 'pending',
		'admin_notes'    => '',
		'consent'        => 1,
		'consent_at'     => $now,
		'created_at'     => $now,
		'updated_at'     => $now,
	);

	$existing = digistore_contact_duplicate( $row['submission_key'] );
	if ( $existing ) {
		return $existing;
	}

	$inserted = $wpdb->insert(
		digistore_contact_table(),
		$row,
		array(
			'%s', // reference
			'%s', // submission_key
			'%d', // user_id
			'%s', // first_name
			'%s', // last_name
			'%s', // email
			'%s', // phone
			'%s', // subject_key
			'%s', // subject_label
			'%s', // message
			'%d', // order_id
			'%s', // order_ref
			'%d', // product_id
			'%s', // page_url
			'%d', // ticket_id
			'%s', // status
			'%s', // mail_status
			'%s', // admin_notes
			'%d', // consent
			'%s', // consent_at
			'%s', // created_at
			'%s', // updated_at
		)
	);
	if ( false === $inserted ) {
		error_log( 'DigiStore: contact submission database insert failed: ' . $wpdb->last_error );
		return new WP_Error( 'dscm_db_insert', __( 'The message could not be saved. Please try again.', 'digistore' ) );
	}

	$row['id'] = (int) $wpdb->insert_id;
	return $row;
}

function digistore_contact_update_record( $record_id, $data ) {
	global $wpdb;
	if ( ! $record_id ) {
		return false;
	}
	$data['updated_at'] = current_time( 'mysql', true );
	return false !== $wpdb->update( digistore_contact_table(), $data, array( 'id' => absint( $record_id ) ) );
}

function digistore_contact_inbox_capability() {
	return apply_filters( 'digistore_contact_inbox_capability', 'manage_woocommerce' );
}

function digistore_contact_inbox_can_manage() {
	return current_user_can( digistore_contact_inbox_capability() ) || current_user_can( 'manage_options' );
}

add_action( 'admin_menu', function() {
	add_submenu_page(
		'digistore-support',
		__( 'Contact Messages', 'digistore' ),
		__( 'Contact Messages', 'digistore' ),
		digistore_contact_inbox_capability(),
		'digistore-contact-messages',
		'digistore_contact_inbox_admin_page'
	);
}, 20 );

function digistore_contact_inbox_handle_actions() {
	if ( 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	if ( ! isset( $_POST['dscm_action_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['dscm_action_nonce'] ), 'dscm_action' ) ) {
		return;
	}
	if ( ! digistore_contact_inbox_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}

	$action = sanitize_key( wp_unslash( $_POST['dscm_action'] ?? '' ) );

	if ( 'reply' === $action ) {
		$id = absint( $_POST['message_id'] ?? 0 );
		$reply = sanitize_textarea_field( wp_unslash( $_POST['reply'] ?? '' ) );
		$notes = sanitize_textarea_field( wp_unslash( $_POST['admin_notes'] ?? '' ) );
		$row = digistore_contact_get_message( $id );
		if ( $row ) {
			digistore_contact_update_record( $id, array( 'admin_notes' => $notes ) );
		if ( '' !== $reply && is_email( $row['email'] ) ) {
				$subject = sprintf( __( 'Re: %s [%s]', 'digistore' ), $row['subject_label'], $row['reference'] );
			$admin_email = sanitize_email( get_option( 'admin_email' ) );
			$headers = array( 'Content-Type: text/html; charset=UTF-8' );
			if ( is_email( $admin_email ) ) {
				$headers[] = 'Reply-To: ' . $admin_email;
			}
				$body = '<p>' . nl2br( esc_html( $reply ) ) . '</p><hr><p><strong>' . esc_html__( 'Reference:', 'digistore' ) . '</strong> ' . esc_html( $row['reference'] ) . '</p>';
				if ( wp_mail( $row['email'], $subject, $body, $headers ) ) {
					digistore_contact_update_record( $id, array( 'status' => 'replied', 'replied_at' => current_time( 'mysql', true ) ) );
				}
			}
		}
	}

	if ( in_array( $action, array( 'read', 'replied', 'archived', 'new' ), true ) ) {
		foreach ( array_map( 'absint', (array) ( $_POST['message_ids'] ?? array() ) ) as $id ) {
			$update = array( 'status' => $action );
			if ( 'read' === $action ) {
				$update['read_at'] = current_time( 'mysql', true );
			}
			digistore_contact_update_record( $id, $update );
		}
	}

	if ( 'delete' === $action ) {
		global $wpdb;
		foreach ( array_map( 'absint', (array) ( $_POST['message_ids'] ?? array() ) ) as $id ) {
			if ( $id ) {
				$wpdb->delete( digistore_contact_table(), array( 'id' => $id ), array( '%d' ) );
			}
		}
	}

	wp_safe_redirect( remove_query_arg( 'message', wp_get_referer() ?: admin_url( 'admin.php?page=digistore-contact-messages' ) ) );
	exit;
}
add_action( 'admin_init', 'digistore_contact_inbox_handle_actions' );

function digistore_contact_get_message( $id ) {
	global $wpdb;
	$id = absint( $id );
	if ( ! $id ) {
		return false;
	}
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . digistore_contact_table() . " WHERE id = %d", $id ), ARRAY_A );
}

function digistore_contact_inbox_admin_page() {
	if ( ! digistore_contact_inbox_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}

	global $wpdb;
	$table = digistore_contact_table();
	$status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
	$mail_status = sanitize_key( wp_unslash( $_GET['mail_status'] ?? '' ) );
	$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$per_page = 25;
	$where = array( '1=1' );
	$params = array();

	if ( $status ) {
		$where[] = 'status = %s';
		$params[] = $status;
	}
	if ( $mail_status ) {
		$where[] = 'mail_status = %s';
		$params[] = $mail_status;
	}
	if ( $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(reference LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR subject_label LIKE %s OR message LIKE %s)';
		array_push( $params, $like, $like, $like, $like, $like, $like );
	}

	$where_sql = implode( ' AND ', $where );
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	$total = $params ? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : (int) $wpdb->get_var( $count_sql );
	$pages = max( 1, (int) ceil( $total / $per_page ) );
	$offset = ( $paged - 1 ) * $per_page;
	$list_params = array_merge( $params, array( $per_page, $offset ) );
	$list_sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A );

	$selected = isset( $_GET['message'] ) ? absint( $_GET['message'] ) : 0;
	$message = $selected ? digistore_contact_get_message( $selected ) : false;
	if ( $message && 'new' === $message['status'] ) {
		digistore_contact_update_record( $selected, array( 'status' => 'read', 'read_at' => current_time( 'mysql', true ) ) );
		$message['status'] = 'read';
		$message['read_at'] = current_time( 'mysql', true );
	}

	$base = admin_url( 'admin.php?page=digistore-contact-messages' );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Contact Messages', 'digistore' ); ?></h1>
		<hr class="wp-header-end">

		<form method="get" class="dscm-toolbar">
			<input type="hidden" name="page" value="digistore-contact-messages">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search messages...', 'digistore' ); ?>">
			<select name="status">
				<option value=""><?php esc_html_e( 'All statuses', 'digistore' ); ?></option>
				<?php foreach ( array( 'new', 'read', 'replied', 'archived' ) as $option ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $status, $option ); ?>><?php echo esc_html( ucfirst( $option ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="mail_status">
				<option value=""><?php esc_html_e( 'Any mail status', 'digistore' ); ?></option>
				<?php foreach ( array( 'pending', 'sent', 'failed' ) as $option ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $mail_status, $option ); ?>><?php echo esc_html( ucfirst( $option ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', 'digistore' ), 'secondary', '', false ); ?>
		</form>

		<div style="display:grid;grid-template-columns:minmax(420px,1.35fr) minmax(320px,.65fr);gap:16px">
			<div>
				<form method="post">
					<?php wp_nonce_field( 'dscm_action', 'dscm_action_nonce' ); ?>
					<select name="dscm_action" aria-label="<?php esc_attr_e( 'Bulk action', 'digistore' ); ?>">
						<option value=""><?php esc_html_e( 'Bulk actions', 'digistore' ); ?></option>
						<option value="read"><?php esc_html_e( 'Mark read', 'digistore' ); ?></option>
						<option value="replied"><?php esc_html_e( 'Mark replied', 'digistore' ); ?></option>
						<option value="archived"><?php esc_html_e( 'Archive', 'digistore' ); ?></option>
						<option value="new"><?php esc_html_e( 'Mark new', 'digistore' ); ?></option>
						<option value="delete"><?php esc_html_e( 'Delete', 'digistore' ); ?></option>
					</select>
					<?php submit_button( __( 'Apply', 'digistore' ), 'secondary', '', false ); ?>
					<table class="widefat fixed striped">
						<thead><tr>
							<td class="check-column"><input type="checkbox" id="dscm-check-all"></td>
							<th><?php esc_html_e( 'Reference', 'digistore' ); ?></th>
							<th><?php esc_html_e( 'Sender', 'digistore' ); ?></th>
							<th><?php esc_html_e( 'Subject', 'digistore' ); ?></th>
							<th><?php esc_html_e( 'Status', 'digistore' ); ?></th>
						</tr></thead>
						<tbody>
						<?php if ( ! $rows ) : ?>
							<tr><td colspan="5"><?php esc_html_e( 'No contact messages found.', 'digistore' ); ?></td></tr>
						<?php else : foreach ( $rows as $row ) : ?>
							<tr>
								<th class="check-column"><input type="checkbox" name="message_ids[]" value="<?php echo esc_attr( $row['id'] ); ?>"></th>
								<td><strong><a href="<?php echo esc_url( add_query_arg( array( 'message' => (int) $row['id'] ), $base ) ); ?>"><?php echo esc_html( $row['reference'] ); ?></a></strong><br><small><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format'), $row['created_at'] ) ); ?></small></td>
								<td><?php echo esc_html( trim( $row['first_name'] . ' ' . $row['last_name'] ) ); ?><br><small><?php echo esc_html( $row['email'] ); ?></small></td>
								<td><?php echo esc_html( $row['subject_label'] ); ?><br><small><?php echo esc_html( ucfirst( $row['mail_status'] ) ); ?></small></td>
								<td><?php echo esc_html( ucfirst( $row['status'] ) ); ?></td>
							</tr>
						<?php endforeach; endif; ?>
						</tbody>
					</table>
				</form>

				<?php if ( $pages > 1 ) : ?>
					<div class="tablenav"><div class="tablenav-pages">
						<?php echo paginate_links( array(
							'base'      => add_query_arg( 'paged', '%#%', remove_query_arg( 'message' ) ),
							'format'    => '',
							'current'   => $paged,
							'total'     => $pages,
							'add_args'  => array_filter( array( 'status' => $status, 'mail_status' => $mail_status, 's' => $search ) ),
						) ); ?>
					</div></div>
				<?php endif; ?>
			</div>

			<div class="postbox" style="min-height:420px">
				<div class="inside">
					<?php if ( ! $message ) : ?>
						<p><?php esc_html_e( 'Select a message to view it.', 'digistore' ); ?></p>
					<?php else : ?>
						<h2><?php echo esc_html( $message['subject_label'] ); ?></h2>
						<p><strong><?php echo esc_html( $message['reference'] ); ?></strong></p>
						<p><?php echo esc_html( trim( $message['first_name'] . ' ' . $message['last_name'] ) ); ?> &lt;<?php echo esc_html( $message['email'] ); ?>&gt;</p>
						<?php if ( $message['phone'] ) : ?><p><?php echo esc_html__( 'Phone:', 'digistore' ); ?> <?php echo esc_html( $message['phone'] ); ?></p><?php endif; ?>
						<?php if ( $message['order_id'] || $message['order_ref'] ) : ?><p><?php echo esc_html__( 'Order:', 'digistore' ); ?> <?php echo esc_html( $message['order_ref'] ?: '#' . $message['order_id'] ); ?></p><?php endif; ?>
						<?php if ( $message['product_id'] ) : ?><p><?php echo esc_html__( 'Product ID:', 'digistore' ); ?> <?php echo esc_html( $message['product_id'] ); ?></p><?php endif; ?>
						<?php if ( $message['ticket_id'] ) : ?><p><?php echo esc_html__( 'Support ticket ID:', 'digistore' ); ?> <?php echo esc_html( $message['ticket_id'] ); ?></p><?php endif; ?>
						<p><strong><?php echo esc_html__( 'Email:', 'digistore' ); ?></strong> <?php echo esc_html( ucfirst( $message['mail_status'] ) ); ?></p>
						<hr>
						<div style="white-space:pre-wrap"><?php echo esc_html( $message['message'] ); ?></div>
						<hr>
						<form method="post">
							<?php wp_nonce_field( 'dscm_action', 'dscm_action_nonce' ); ?>
							<input type="hidden" name="dscm_action" value="reply">
							<input type="hidden" name="message_id" value="<?php echo esc_attr( $message['id'] ); ?>">
							<p><label for="dscm-reply"><strong><?php esc_html_e( 'Reply', 'digistore' ); ?></strong></label><textarea id="dscm-reply" name="reply" class="large-text" rows="5"></textarea></p>
							<p><label for="dscm-notes"><strong><?php esc_html_e( 'Admin notes', 'digistore' ); ?></strong></label><textarea id="dscm-notes" name="admin_notes" class="large-text" rows="4"><?php echo esc_textarea( $message['admin_notes'] ); ?></textarea></p>
							<?php submit_button( __( 'Save reply and notes', 'digistore' ) ); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<script>
	document.getElementById('dscm-check-all')?.addEventListener('change', function () {
		document.querySelectorAll('input[name="message_ids[]"]').forEach(function (input) { input.checked = this.checked; }.bind(this));
	});
	</script>
	<?php
}
