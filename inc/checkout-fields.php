<?php
/**
 * DigiStore — Checkout Field Manager
 *
 * Every checkout Information field (billing, shipping, additional) becomes
 * editable, disableable, deletable (custom fields) and extendable from
 * WooCommerce → Checkout Fields. Values are validated, saved to order meta
 * and shown in admin, emails and order details.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DIGISTORE_CO_FIELDS_OPTION', 'digistore_checkout_fields' );

/* ------------------------------------------------------------------ */
/* Groups + defaults                                                   */
/* ------------------------------------------------------------------ */

function digistore_co_field_groups() {
	return array(
		'billing'  => __( 'Billing / Contact information', 'digistore' ),
		'shipping' => __( 'Shipping address', 'digistore' ),
		'order'    => __( 'Additional information', 'digistore' ),
	);
}

function digistore_co_field_types() {
	return array(
		'text'     => __( 'Text', 'digistore' ),
		'email'    => __( 'Email', 'digistore' ),
		'tel'      => __( 'Phone', 'digistore' ),
		'number'   => __( 'Number', 'digistore' ),
		'textarea' => __( 'Textarea', 'digistore' ),
		'select'   => __( 'Select', 'digistore' ),
		'radio'    => __( 'Radio', 'digistore' ),
		'checkbox' => __( 'Checkbox', 'digistore' ),
		'date'     => __( 'Date', 'digistore' ),
		'country'  => __( 'Country', 'digistore' ),
		'state'    => __( 'State', 'digistore' ),
	);
}

/**
 * WooCommerce default field definitions (labels match WC core defaults).
 */
function digistore_co_default_fields() {
	$billing = array(
		'billing_first_name' => array( 'label' => 'First name', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-first' ), 'priority' => 10 ),
		'billing_last_name'  => array( 'label' => 'Last name', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-last' ), 'priority' => 20 ),
		'billing_company'    => array( 'label' => 'Company name', 'type' => 'text', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 30 ),
		'billing_country'    => array( 'label' => 'Country / Region', 'type' => 'country', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 40 ),
		'billing_address_1'  => array( 'label' => 'Street address', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 50, 'placeholder' => 'House number and street name' ),
		'billing_address_2'  => array( 'label' => 'Apartment, suite, unit, etc.', 'type' => 'text', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 60, 'placeholder' => 'Apartment, suite, unit, etc. (optional)' ),
		'billing_city'       => array( 'label' => 'Town / City', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 70 ),
		'billing_state'      => array( 'label' => 'State / County', 'type' => 'state', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 80 ),
		'billing_postcode'   => array( 'label' => 'Postcode / ZIP', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 90 ),
		'billing_phone'      => array( 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 100 ),
		'billing_email'      => array( 'label' => 'Email address', 'type' => 'email', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 110 ),
	);
	$shipping = array(
		'shipping_first_name' => array( 'label' => 'First name', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-first' ), 'priority' => 10 ),
		'shipping_last_name'  => array( 'label' => 'Last name', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-last' ), 'priority' => 20 ),
		'shipping_company'    => array( 'label' => 'Company name', 'type' => 'text', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 30 ),
		'shipping_country'    => array( 'label' => 'Country / Region', 'type' => 'country', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 40 ),
		'shipping_address_1'  => array( 'label' => 'Street address', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 50, 'placeholder' => 'House number and street name' ),
		'shipping_address_2'  => array( 'label' => 'Apartment, suite, unit, etc.', 'type' => 'text', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 60, 'placeholder' => 'Apartment, suite, unit, etc. (optional)' ),
		'shipping_city'       => array( 'label' => 'Town / City', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 70 ),
		'shipping_state'      => array( 'label' => 'State / County', 'type' => 'state', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 80 ),
		'shipping_postcode'   => array( 'label' => 'Postcode / ZIP', 'type' => 'text', 'required' => true, 'class' => array( 'form-row-wide' ), 'priority' => 90 ),
	);
	$order = array(
		'order_comments' => array( 'label' => 'Order notes', 'type' => 'textarea', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 10, 'placeholder' => 'Notes about your order, e.g. special notes for delivery.' ),
	);

	$defaults = array( 'billing' => $billing, 'shipping' => $shipping, 'order' => $order );
	foreach ( $defaults as $group => $fields ) {
		foreach ( $fields as $key => $def ) {
			$defaults[ $group ][ $key ] = array_merge(
				array(
					'label'       => $key,
					'placeholder' => '',
					'type'        => 'text',
					'required'    => false,
					'enabled'     => true,
					'class'       => array( 'form-row-wide' ),
					'priority'    => 10,
					'options'     => array(),
					'custom'      => false,
				),
				$def
			);
		}
	}
	return $defaults;
}

/**
 * Migrate the legacy Customizer hide/optional/order toggles into the registry
 * on first run so existing behavior is preserved.
 */
function digistore_co_migrate_legacy( $defaults ) {
	$hide = array(
		'billing_company'   => 'digistore_co_hide_company',
		'billing_phone'     => 'digistore_co_hide_phone',
		'billing_address_2' => 'digistore_co_hide_addr2',
		'billing_postcode'  => 'digistore_co_hide_postcode',
		'billing_state'     => 'digistore_co_hide_state',
	);
	foreach ( $hide as $key => $mod ) {
		if ( get_theme_mod( $mod, false ) && isset( $defaults['billing'][ $key ] ) ) {
			$defaults['billing'][ $key ]['enabled'] = false;
		}
	}
	$optional = array(
		'billing_postcode' => 'digistore_co_opt_postcode',
		'billing_state'    => 'digistore_co_opt_state',
		'billing_phone'    => 'digistore_co_opt_phone',
	);
	foreach ( $optional as $key => $mod ) {
		if ( get_theme_mod( $mod, false ) && isset( $defaults['billing'][ $key ] ) ) {
			$defaults['billing'][ $key ]['required'] = false;
		}
	}
	$order = array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'digistore_co_billing_order', '' ) ) ) );
	if ( ! empty( $order ) ) {
		$prio = 10;
		foreach ( $order as $key ) {
			if ( isset( $defaults['billing'][ $key ] ) ) {
				$defaults['billing'][ $key ]['priority'] = $prio;
				$prio += 10;
			}
		}
	}
	return $defaults;
}

function digistore_co_get_fields() {
	$saved = get_option( DIGISTORE_CO_FIELDS_OPTION, null );
	if ( is_array( $saved ) && isset( $saved['billing'], $saved['shipping'], $saved['order'] ) ) {
		return apply_filters( 'digistore_co_fields', $saved );
	}
	$defaults = digistore_co_migrate_legacy( digistore_co_default_fields() );
	update_option( DIGISTORE_CO_FIELDS_OPTION, $defaults, false );
	return apply_filters( 'digistore_co_fields', $defaults );
}

/* ------------------------------------------------------------------ */
/* Key + value sanitization                                            */
/* ------------------------------------------------------------------ */

function digistore_co_validate_key( $key, $group ) {
	$key = strtolower( trim( (string) $key ) );
	$key = preg_replace( '/[^a-z0-9_]/', '_', $key );
	$key = trim( $key, '_' );
	if ( '' === $key ) {
		return '';
	}
	if ( in_array( $group, array( 'billing', 'shipping' ), true ) && 0 !== strpos( $key, $group . '_' ) ) {
		$key = $group . '_' . $key;
	}
	if ( strlen( $key ) > 64 ) {
		$key = substr( $key, 0, 64 );
	}
	return $key;
}

function digistore_co_sanitize_value( $def, $value ) {
	$type = isset( $def['type'] ) ? $def['type'] : 'text';
	if ( is_array( $value ) ) {
		$value = implode( ', ', array_map( 'sanitize_text_field', $value ) );
	}
	$value = is_string( $value ) ? $value : (string) $value;
	switch ( $type ) {
		case 'email':
			return sanitize_email( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'number':
			return is_numeric( $value ) ? $value + 0 : '';
		case 'checkbox':
			return in_array( strtolower( trim( $value ) ), array( '1', 'yes', 'on', 'true' ), true ) ? '1' : '';
		case 'select':
		case 'radio':
			$value = sanitize_key( $value );
			if ( ! empty( $def['options'] ) && is_array( $def['options'] ) && ! array_key_exists( $value, $def['options'] ) ) {
				return '';
			}
			return $value;
		case 'date':
			$value = sanitize_text_field( $value );
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		default:
			return sanitize_text_field( $value );
	}
}

/* ------------------------------------------------------------------ */
/* Frontend: apply registry to WooCommerce fields                      */
/* ------------------------------------------------------------------ */

function digistore_co_apply( $fields ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}
	$registry = digistore_co_get_fields();
	foreach ( array( 'billing', 'shipping', 'order' ) as $group ) {
		if ( empty( $fields[ $group ] ) || ! is_array( $fields[ $group ] ) ) {
			$fields[ $group ] = array();
		}
		// Custom fields first so they exist even when WC core omits the group.
		foreach ( (array) ( $registry[ $group ] ?? array() ) as $key => $def ) {
			if ( empty( $def['custom'] ) || ! empty( $fields[ $group ][ $key ] ) ) {
				continue;
			}
			if ( empty( $def['enabled'] ) ) {
				continue;
			}
			$fields[ $group ][ $key ] = digistore_co_to_wc_field( $key, $def );
		}
		// Apply registry overrides to every present field.
		foreach ( $fields[ $group ] as $key => $field ) {
			if ( ! isset( $registry[ $group ][ $key ] ) ) {
				continue;
			}
			$def = $registry[ $group ][ $key ];
			if ( empty( $def['enabled'] ) ) {
				unset( $fields[ $group ][ $key ] );
				continue;
			}
			if ( is_array( $field ) ) {
				if ( '' !== (string) ( $def['label'] ?? '' ) ) {
					$field['label'] = $def['label'];
				}
				if ( isset( $def['placeholder'] ) ) {
					$field['placeholder'] = $def['placeholder'];
				}
				$field['required'] = ! empty( $def['required'] );
				if ( ! empty( $def['class'] ) ) {
					$field['class'] = array_values( array_unique( array_map( 'sanitize_html_class', (array) $def['class'] ) ) );
				}
				if ( isset( $def['priority'] ) ) {
					$field['priority'] = max( 1, (int) $def['priority'] );
				}
				if ( ! empty( $def['custom'] ) && ! empty( $def['type'] ) ) {
					$field['type'] = $def['type'];
				}
				if ( ! empty( $def['options'] ) && in_array( $field['type'] ?? '', array( 'select', 'radio' ), true ) ) {
					$field['options'] = $def['options'];
				}
				$fields[ $group ][ $key ] = $field;
			}
		}
	}
	return $fields;
}
// Run before Customizer quick toggles (priority 20) so both work cleanly without fighting.
add_filter( 'woocommerce_checkout_fields', 'digistore_co_apply', 15 );

function digistore_co_to_wc_field( $key, $def ) {
	$field = array(
		'label'       => isset( $def['label'] ) ? $def['label'] : $key,
		'placeholder' => isset( $def['placeholder'] ) ? $def['placeholder'] : '',
		'type'        => isset( $def['type'] ) ? $def['type'] : 'text',
		'required'    => ! empty( $def['required'] ),
		'class'       => ! empty( $def['class'] ) ? array_values( (array) $def['class'] ) : array( 'form-row-wide' ),
		'priority'    => isset( $def['priority'] ) ? max( 1, (int) $def['priority'] ) : 10,
	);
	if ( in_array( $field['type'], array( 'select', 'radio' ), true ) && ! empty( $def['options'] ) ) {
		$field['options'] = $def['options'];
	}
	return apply_filters( 'digistore_co_wc_field', $field, $key, $def );
}

/* ------------------------------------------------------------------ */
/* Validation + saving                                                 */
/* ------------------------------------------------------------------ */

add_action( 'woocommerce_checkout_process', 'digistore_co_validate' );

function digistore_co_shipping_active() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->cart->needs_shipping_address() ) {
		return false;
	}
	$ship_only = 'shipping_only' === get_option( 'woocommerce_ship_to_destination' );
	if ( $ship_only ) {
		return true;
	}
	return ! empty( $_POST['ship_to_different_address'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
}

function digistore_co_validate() {
	$registry     = digistore_co_get_fields();
	$ship_active  = digistore_co_shipping_active();
	foreach ( array( 'billing', 'shipping', 'order' ) as $group ) {
		if ( 'shipping' === $group && ! $ship_active ) {
			continue;
		}
		foreach ( (array) ( $registry[ $group ] ?? array() ) as $key => $def ) {
			if ( empty( $def['custom'] ) || empty( $def['enabled'] ) || empty( $def['required'] ) ) {
				continue;
			}
			$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$val = digistore_co_sanitize_value( $def, $raw );
			if ( '' === trim( (string) $val ) && function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( sprintf( __( '%s is a required field.', 'digistore' ), $def['label'] ), 'error' );
			}
		}
	}
}

add_action( 'woocommerce_checkout_create_order', 'digistore_co_save', 20, 2 );

function digistore_co_save( $order, $data ) {
	$registry    = digistore_co_get_fields();
	$ship_active = digistore_co_shipping_active();
	foreach ( array( 'billing', 'shipping', 'order' ) as $group ) {
		if ( 'shipping' === $group && ! $ship_active ) {
			continue;
		}
		foreach ( (array) ( $registry[ $group ] ?? array() ) as $key => $def ) {
			if ( empty( $def['custom'] ) || empty( $def['enabled'] ) ) {
				continue;
			}
			if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				continue;
			}
			$val = digistore_co_sanitize_value( $def, wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( method_exists( $order, 'update_meta_data' ) ) {
				$order->update_meta_data( '_' . $key, $val );
			}
		}
	}
}

/* ------------------------------------------------------------------ */
/* Display saved values (admin, emails, customer order)                */
/* ------------------------------------------------------------------ */

function digistore_co_custom_values( $order, $groups = array( 'billing', 'shipping', 'order' ) ) {
	if ( ! $order || ! method_exists( $order, 'get_meta' ) ) {
		return array();
	}
	$registry = digistore_co_get_fields();
	$out      = array();
	foreach ( (array) $groups as $group ) {
		foreach ( (array) ( $registry[ $group ] ?? array() ) as $key => $def ) {
			if ( empty( $def['custom'] ) || empty( $def['enabled'] ) ) {
				continue;
			}
			$val = $order->get_meta( '_' . $key, true );
			if ( '' === (string) $val ) {
				continue;
			}
			if ( 'checkbox' === ( $def['type'] ?? '' ) ) {
				$val = $val ? __( 'Yes', 'digistore' ) : __( 'No', 'digistore' );
			} elseif ( in_array( $def['type'] ?? '', array( 'select', 'radio' ), true ) && isset( $def['options'][ $val ] ) ) {
				$val = $def['options'][ $val ];
			}
			$out[] = array( 'label' => $def['label'], 'value' => $val );
		}
	}
	return $out;
}

add_action( 'woocommerce_admin_order_data_after_billing_address', 'digistore_co_admin_display_billing' );
add_action( 'woocommerce_admin_order_data_after_shipping_address', 'digistore_co_admin_display_shipping' );

function digistore_co_admin_display_billing( $order ) {
	$rows = digistore_co_custom_values( $order, array( 'billing', 'order' ) );
	if ( ! $rows ) {
		return;
	}
	echo '<div class="digistore-co-meta"><h4>' . esc_html__( 'Additional checkout fields', 'digistore' ) . '</h4>';
	foreach ( $rows as $row ) {
		echo '<p><strong>' . esc_html( $row['label'] ) . ':</strong> ' . esc_html( (string) $row['value'] ) . '</p>';
	}
	echo '</div>';
}

function digistore_co_admin_display_shipping( $order ) {
	$rows = digistore_co_custom_values( $order, array( 'shipping' ) );
	if ( ! $rows ) {
		return;
	}
	echo '<div class="digistore-co-meta"><h4>' . esc_html__( 'Additional shipping fields', 'digistore' ) . '</h4>';
	foreach ( $rows as $row ) {
		echo '<p><strong>' . esc_html( $row['label'] ) . ':</strong> ' . esc_html( (string) $row['value'] ) . '</p>';
	}
	echo '</div>';
}

add_filter( 'woocommerce_email_order_meta_fields', 'digistore_co_email_fields', 10, 3 );

function digistore_co_email_fields( $fields, $sent_to_admin, $order ) {
	foreach ( digistore_co_custom_values( $order ) as $row ) {
		$fields[] = array( 'label' => $row['label'], 'value' => (string) $row['value'] );
	}
	return $fields;
}

add_action( 'woocommerce_order_details_after_customer_details', 'digistore_co_thankyou_display' );

function digistore_co_thankyou_display( $order ) {
	$rows = digistore_co_custom_values( $order );
	if ( ! $rows ) {
		return;
	}
	echo '<section class="woocommerce-digistore-co"><h2>' . esc_html__( 'Additional details', 'digistore' ) . '</h2><table class="shop_table"><tbody>';
	foreach ( $rows as $row ) {
		echo '<tr><th>' . esc_html( $row['label'] ) . '</th><td>' . esc_html( (string) $row['value'] ) . '</td></tr>';
	}
	echo '</tbody></table></section>';
}

/* ------------------------------------------------------------------ */
/* Admin UI: WooCommerce → Checkout Fields                             */
/* ------------------------------------------------------------------ */

add_action( 'admin_menu', function() {
	add_submenu_page(
		'woocommerce',
		__( 'Checkout Fields', 'digistore' ),
		__( 'Checkout Fields', 'digistore' ),
		'manage_woocommerce',
		'digistore-checkout-fields',
		'digistore_co_admin_page'
	);
} );

add_action( 'admin_post_digistore_co_save', 'digistore_co_handle_save' );

function digistore_co_handle_save() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ), 403 );
	}
	check_admin_referer( 'digistore_co_save' );

	$registry = digistore_co_get_fields();
	$posted   = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();

	foreach ( digistore_co_field_groups() as $group => $label ) {
		foreach ( (array) ( $registry[ $group ] ?? array() ) as $key => $def ) {
			$row = isset( $posted[ $group ][ $key ] ) && is_array( $posted[ $group ][ $key ] ) ? $posted[ $group ][ $key ] : null;
			// Disabled core field rows still post via hidden enabled=0; missing rows stay as-is.
			if ( null === $row ) {
				continue;
			}
			if ( ! empty( $_POST['delete_field'] ) && $group . '|' . $key === sanitize_text_field( wp_unslash( (string) $_POST['delete_field'] ) ) ) {
				if ( ! empty( $def['custom'] ) ) {
					unset( $registry[ $group ][ $key ] );
				}
				continue;
			}
			$registry[ $group ][ $key ]['label']       = sanitize_text_field( $row['label'] ?? $def['label'] );
			$registry[ $group ][ $key ]['placeholder'] = sanitize_text_field( $row['placeholder'] ?? '' );
			$registry[ $group ][ $key ]['required']    = ! empty( $row['required'] );
			$registry[ $group ][ $key ]['enabled']     = ! empty( $row['enabled'] );
			$width = sanitize_key( $row['width'] ?? 'wide' );
			$registry[ $group ][ $key ]['class'] = 'half-first' === $width
				? array( 'form-row-first' )
				: ( 'half-last' === $width ? array( 'form-row-last' ) : array( 'form-row-wide' ) );
			$registry[ $group ][ $key ]['priority'] = max( 1, min( 1000, absint( $row['priority'] ?? $def['priority'] ) ) );
			if ( ! empty( $def['custom'] ) ) {
				$types = digistore_co_field_types();
				$type  = sanitize_key( $row['type'] ?? $def['type'] );
				if ( isset( $types[ $type ] ) ) {
					$registry[ $group ][ $key ]['type'] = $type;
				}
				$registry[ $group ][ $key ]['options'] = digistore_co_parse_options( $row['options'] ?? '' );
			}
		}
	}

	// Add-new-field form.
	$new_group = sanitize_key( $_POST['new_group'] ?? '' );
	$new_label = sanitize_text_field( wp_unslash( $_POST['new_label'] ?? '' ) );
	if ( '' !== $new_label && isset( $registry[ $new_group ] ) ) {
		$raw_key = sanitize_text_field( wp_unslash( $_POST['new_key'] ?? '' ) );
		$key     = digistore_co_validate_key( '' !== $raw_key ? $raw_key : $new_label, $new_group );
		$types   = digistore_co_field_types();
		$type    = sanitize_key( $_POST['new_type'] ?? 'text' );
		if ( '' !== $key && ! isset( $registry[ $new_group ][ $key ] ) && isset( $types[ $type ] ) ) {
			$max_prio = 0;
			foreach ( $registry[ $new_group ] as $existing ) {
				$max_prio = max( $max_prio, (int) ( $existing['priority'] ?? 0 ) );
			}
			$registry[ $new_group ][ $key ] = array(
				'label'       => $new_label,
				'placeholder' => sanitize_text_field( wp_unslash( $_POST['new_placeholder'] ?? '' ) ),
				'type'        => $type,
				'required'    => ! empty( $_POST['new_required'] ),
				'enabled'     => true,
				'class'       => array( 'form-row-wide' ),
				'priority'    => $max_prio + 10,
				'options'     => digistore_co_parse_options( wp_unslash( $_POST['new_options'] ?? '' ) ),
				'custom'      => true,
			);
		}
	}

	update_option( DIGISTORE_CO_FIELDS_OPTION, $registry, false );

	$redirect = add_query_arg(
		array( 'page' => 'digistore-checkout-fields', 'updated' => '1' ),
		admin_url( 'admin.php' )
	);
	wp_safe_redirect( $redirect );
	exit;
}

function digistore_co_parse_options( $raw ) {
	$options = array();
	foreach ( preg_split( '/\r?\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( false !== strpos( $line, ':' ) ) {
			list( $k, $v ) = array_map( 'trim', explode( ':', $line, 2 ) );
		} else {
			$k = sanitize_key( $line );
			$v = $line;
		}
		if ( '' !== $k && '' !== $v ) {
			$options[ sanitize_key( $k ) ] = sanitize_text_field( $v );
		}
	}
	return $options;
}

function digistore_co_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}
	$registry = digistore_co_get_fields();
	$groups   = digistore_co_field_groups();
	$types    = digistore_co_field_types();
	$updated  = isset( $_GET['updated'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Checkout Fields', 'digistore' ); ?></h1>
		<?php if ( $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Checkout fields saved.', 'digistore' ); ?></p></div>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'Edit labels, placeholders, widths, order and required status. Disable fields you do not need. Only custom fields can be deleted or change type.', 'digistore' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="digistore_co_save">
			<?php wp_nonce_field( 'digistore_co_save' ); ?>

			<?php foreach ( $groups as $group => $group_label ) : ?>
				<h2><?php echo esc_html( $group_label ); ?></h2>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr>
						<th style="width:26px"><?php esc_html_e( 'On', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Field', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Label', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Placeholder', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Type', 'digistore' ); ?></th>
						<th style="width:70px"><?php esc_html_e( 'Required', 'digistore' ); ?></th>
						<th style="width:110px"><?php esc_html_e( 'Width', 'digistore' ); ?></th>
						<th style="width:70px"><?php esc_html_e( 'Order', 'digistore' ); ?></th>
						<th style="width:70px"><?php esc_html_e( 'Delete', 'digistore' ); ?></th>
					</tr></thead>
					<tbody>
					<?php
					$rows = $registry[ $group ];
					uasort( $rows, function( $a, $b ) { return ( (int) $a['priority'] ) - ( (int) $b['priority'] ); } );
					foreach ( $rows as $key => $def ) :
						$base  = 'fields[' . $group . '][' . esc_attr( $key ) . ']';
						$class = in_array( 'form-row-first', (array) $def['class'], true ) ? 'half-first' : ( in_array( 'form-row-last', (array) $def['class'], true ) ? 'half-last' : 'wide' );
						?>
						<tr>
							<td><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[enabled]" value="1" <?php checked( ! empty( $def['enabled'] ) ); ?> aria-label="<?php esc_attr_e( 'Enabled', 'digistore' ); ?>"></td>
							<td><code><?php echo esc_html( $key ); ?></code><?php if ( ! empty( $def['custom'] ) ) : ?> <span class="dashicons dashicons-star-filled" title="<?php esc_attr_e( 'Custom field', 'digistore' ); ?>"></span><?php endif; ?></td>
							<td><input type="text" class="regular-text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $def['label'] ); ?>" required></td>
							<td><input type="text" class="regular-text" name="<?php echo esc_attr( $base ); ?>[placeholder]" value="<?php echo esc_attr( $def['placeholder'] ?? '' ); ?>"></td>
							<td>
								<?php if ( ! empty( $def['custom'] ) ) : ?>
									<select name="<?php echo esc_attr( $base ); ?>[type]">
										<?php foreach ( $types as $tkey => $tlabel ) : ?>
											<option value="<?php echo esc_attr( $tkey ); ?>" <?php selected( $def['type'], $tkey ); ?>><?php echo esc_html( $tlabel ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php else : ?>
									<?php echo esc_html( $types[ $def['type'] ] ?? $def['type'] ); ?>
								<?php endif; ?>
							</td>
							<td><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[required]" value="1" <?php checked( ! empty( $def['required'] ) ); ?> aria-label="<?php esc_attr_e( 'Required', 'digistore' ); ?>"></td>
							<td>
								<select name="<?php echo esc_attr( $base ); ?>[width]" aria-label="<?php esc_attr_e( 'Width', 'digistore' ); ?>">
									<option value="wide" <?php selected( $class, 'wide' ); ?>><?php esc_html_e( 'Full', 'digistore' ); ?></option>
									<option value="half-first" <?php selected( $class, 'half-first' ); ?>><?php esc_html_e( 'Half left', 'digistore' ); ?></option>
									<option value="half-last" <?php selected( $class, 'half-last' ); ?>><?php esc_html_e( 'Half right', 'digistore' ); ?></option>
								</select>
							</td>
							<td><input type="number" name="<?php echo esc_attr( $base ); ?>[priority]" value="<?php echo esc_attr( (int) $def['priority'] ); ?>" min="1" max="1000" style="width:64px"></td>
							<td>
								<?php if ( ! empty( $def['custom'] ) ) : ?>
									<button type="submit" class="button button-link-delete" name="delete_field" value="<?php echo esc_attr( $group . '|' . $key ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this field?', 'digistore' ) ); ?>')"><?php esc_html_e( 'Delete', 'digistore' ); ?></button>
								<?php else : ?>
									<span aria-hidden="true">—</span>
								<?php endif; ?>
								<?php if ( ! empty( $def['custom'] ) && in_array( $def['type'], array( 'select', 'radio' ), true ) ) : ?>
									<textarea name="<?php echo esc_attr( $base ); ?>[options]" rows="2" cols="16" placeholder="<?php esc_attr_e( 'key:Label, one per line', 'digistore' ); ?>"><?php echo esc_textarea( implode( "\n", array_map( function( $k, $v ) { return $k . ':' . $v; }, array_keys( (array) $def['options'] ), (array) $def['options'] ) ) ); ?></textarea>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Add new field', 'digistore' ); ?></h2>
			<table class="form-table" role="presentation">
				<tbody>
					<tr><th scope="row"><label for="co-new-group"><?php esc_html_e( 'Section', 'digistore' ); ?></label></th>
						<td><select id="co-new-group" name="new_group">
							<?php foreach ( $groups as $g => $gl ) : ?><option value="<?php echo esc_attr( $g ); ?>"><?php echo esc_html( $gl ); ?></option><?php endforeach; ?>
						</select></td></tr>
					<tr><th scope="row"><label for="co-new-label"><?php esc_html_e( 'Label', 'digistore' ); ?></label></th>
						<td><input id="co-new-label" type="text" class="regular-text" name="new_label" placeholder="<?php esc_attr_e( 'e.g. VAT number', 'digistore' ); ?>"></td></tr>
					<tr><th scope="row"><label for="co-new-key"><?php esc_html_e( 'Field key (optional)', 'digistore' ); ?></label></th>
						<td><input id="co-new-key" type="text" class="regular-text code" name="new_key" placeholder="<?php esc_attr_e( 'Auto-generated from label', 'digistore' ); ?>"></td></tr>
					<tr><th scope="row"><label for="co-new-type"><?php esc_html_e( 'Type', 'digistore' ); ?></label></th>
						<td><select id="co-new-type" name="new_type">
							<?php foreach ( $types as $tkey => $tlabel ) : ?><option value="<?php echo esc_attr( $tkey ); ?>"><?php echo esc_html( $tlabel ); ?></option><?php endforeach; ?>
						</select></td></tr>
					<tr><th scope="row"><label for="co-new-placeholder"><?php esc_html_e( 'Placeholder', 'digistore' ); ?></label></th>
						<td><input id="co-new-placeholder" type="text" class="regular-text" name="new_placeholder"></td></tr>
					<tr><th scope="row"><label for="co-new-options"><?php esc_html_e( 'Options (select/radio)', 'digistore' ); ?></label></th>
						<td><textarea id="co-new-options" name="new_options" rows="3" cols="40" placeholder="<?php esc_attr_e( "standard:Standard\nvip:VIP", 'digistore' ); ?>"></textarea></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Required', 'digistore' ); ?></th>
						<td><label><input type="checkbox" name="new_required" value="1"> <?php esc_html_e( 'Make this field required', 'digistore' ); ?></label></td></tr>
				</tbody>
			</table>

			<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save checkout fields', 'digistore' ); ?></button></p>
		</form>
	</div>
	<?php
}
