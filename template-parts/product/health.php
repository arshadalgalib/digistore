<?php
/**
 * Template part: Product Health & Status section (single product).
 *
 * Uses the same block markup as all other product tabs (id="health")
 * so the sticky tab nav, scrollspy and Customizer order stay in sync.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( function_exists( 'digistore_ppo_visible' ) && ! digistore_ppo_visible( 'health', $post_id ) ) {
	return;
}
if ( function_exists( 'dsh_is_enabled' ) && ! dsh_is_enabled() ) {
	return;
}

$health = function_exists( 'dsh_get' ) ? dsh_get( $post_id ) : array();
if ( empty( $health ) ) {
	return;
}

$title = get_theme_mod( 'digistore_sp_health_title', '' );
if ( '' === $title ) {
	$title = get_theme_mod( 'dsh_section_title', __( 'Product health & status', 'digistore' ) );
}
$show = get_theme_mod( 'dsh_show_fields', 'version,updated,compatibility,issues,support' );
$show = array_filter( array_map( 'trim', explode( ',', (string) $show ) ) );
if ( empty( $show ) ) {
	return;
}

$rows = array(
	'version'       => array( 'icon' => 'fa-solid fa-tag', 'label' => get_theme_mod( 'dsh_label_version', __( 'Current version', 'digistore' ) ) ),
	'updated'       => array( 'icon' => 'fa-solid fa-rotate', 'label' => get_theme_mod( 'dsh_label_updated', __( 'Last updated', 'digistore' ) ) ),
	'compatibility' => array( 'icon' => 'fa-solid fa-plug-circle-check', 'label' => get_theme_mod( 'dsh_label_compat', __( 'Compatibility', 'digistore' ) ) ),
	'issues'        => array( 'icon' => 'fa-solid fa-triangle-exclamation', 'label' => get_theme_mod( 'dsh_label_issues', __( 'Known issues', 'digistore' ) ) ),
	'support'       => array( 'icon' => 'fa-solid fa-headset', 'label' => get_theme_mod( 'dsh_label_support', __( 'Support status', 'digistore' ) ) ),
	'security'      => array( 'icon' => 'fa-solid fa-shield-halved', 'label' => get_theme_mod( 'dsh_label_security', __( 'Security status', 'digistore' ) ) ),
	'wp'            => array( 'icon' => 'fa-brands fa-wordpress', 'label' => get_theme_mod( 'dsh_label_wp', __( 'WordPress', 'digistore' ) ) ),
	'php'           => array( 'icon' => 'fa-brands fa-php', 'label' => get_theme_mod( 'dsh_label_php', __( 'PHP', 'digistore' ) ) ),
	'docs'          => array( 'icon' => 'fa-solid fa-book', 'label' => get_theme_mod( 'dsh_label_docs', __( 'Documentation', 'digistore' ) ) ),
);

$version_display = '' !== trim( (string) ( $health['version'] ?? '' ) ) ? 'v' . ltrim( trim( (string) $health['version'] ), 'vV' ) : __( 'N/A', 'digistore' );
$vals = array(
	'version'       => $version_display,
	'updated'       => $health['last_updated'] !== '' ? date_i18n( get_option( 'date_format' ), strtotime( $health['last_updated'] ) ) : __( 'N/A', 'digistore' ),
	'compatibility' => dsh_display_value( 'compatibility', $health['compatibility'] ),
	'issues'        => sprintf( _n( '%d issue', '%d issues', absint( $health['known_issues'] ), 'digistore' ), absint( $health['known_issues'] ) ),
	'support'       => dsh_display_value( 'support_status', $health['support_status'] ),
	'security'      => dsh_display_value( 'security_status', $health['security_status'] ),
	'wp'            => trim( ( $health['wp_min'] !== '' ? '≥ ' . $health['wp_min'] : '' ) . ( $health['wp_tested'] !== '' ? ' · ' . sprintf( __( 'tested %s', 'digistore' ), $health['wp_tested'] ) : '' ), ' ·' ) ?: __( 'N/A', 'digistore' ),
	'php'           => trim( ( $health['php_min'] !== '' ? '≥ ' . $health['php_min'] : '' ) . ( $health['php_tested'] !== '' ? ' · ' . sprintf( __( 'tested %s', 'digistore' ), $health['php_tested'] ) : '' ), ' ·' ) ?: __( 'N/A', 'digistore' ),
	'docs'          => '',
);

$badge = array(
	'compatibility' => dsh_badge_class( 'compatibility', $health['compatibility'] ),
	'support'       => dsh_badge_class( 'support_status', $health['support_status'] ),
	'security'      => dsh_badge_class( 'security_status', $health['security_status'] ),
);
?>
<section class="block rv" id="health">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-heart-pulse"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<ul class="health-grid">
		<?php foreach ( $show as $field ) :
			if ( ! isset( $rows[ $field ] ) ) {
				continue;
			}
			if ( 'docs' === $field ) {
				$doc_url = $health['docs_url'] ?? '';
				$cl_url  = $health['changelog_url'] ?? '';
				if ( '' === $doc_url && '' === $cl_url ) {
					continue;
				}
				?>
				<li class="health-row">
					<span class="health-ico"><i class="<?php echo esc_attr( $rows[ $field ]['icon'] ); ?>"></i></span>
					<span class="health-txt"><small><?php echo esc_html( $rows[ $field ]['label'] ); ?></small>
						<span class="health-links">
							<?php if ( '' !== $doc_url ) : ?><a href="<?php echo esc_url( $doc_url ); ?>"><?php esc_html_e( 'Docs', 'digistore' ); ?></a><?php endif; ?>
							<?php if ( '' !== $cl_url ) : ?><a href="<?php echo esc_url( $cl_url ); ?>"><?php esc_html_e( 'Changelog', 'digistore' ); ?></a><?php endif; ?>
						</span>
					</span>
				</li>
				<?php
				continue;
			}
			?>
			<li class="health-row">
				<span class="health-ico"><i class="<?php echo esc_attr( $rows[ $field ]['icon'] ); ?>"></i></span>
				<span class="health-txt"><small><?php echo esc_html( $rows[ $field ]['label'] ); ?></small><strong class="<?php echo isset( $badge[ $field ] ) && '' !== $badge[ $field ] ? esc_attr( 'hb-' . $badge[ $field ] ) : ''; ?>"><?php echo esc_html( $vals[ $field ] ); ?></strong></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
