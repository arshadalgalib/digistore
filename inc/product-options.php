<?php
/**
 * DigiStore — Single Product Page Options (per-product metabox)
 * Panel inside the product editor: section visibility, highlights, features,
 * specs, changelog, FAQ, support, badges, support add-on, URLs, author.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Section registry (shared by metabox, templates, customizer)         */
/* ------------------------------------------------------------------ */

function digistore_ppo_sections() {
	return array(
		'highlights' => __( 'Highlights strip', 'digistore' ),
		'deal'       => __( 'Buy box: deal countdown', 'digistore' ),
		'addon'      => __( 'Buy box: support add-on', 'digistore' ),
		'tabsnav'    => __( 'Sticky tab navigation', 'digistore' ),
		'overview'   => __( 'Overview block', 'digistore' ),
		'features'   => __( 'Features block', 'digistore' ),
		'specs'      => __( 'Specifications block', 'digistore' ),
		'changelog'  => __( 'Changelog block', 'digistore' ),
		'reviews'    => __( 'Reviews block', 'digistore' ),
		'faq'        => __( 'FAQ block', 'digistore' ),
		'support'    => __( 'Support block', 'digistore' ),
		'health'     => __( 'Health & status block', 'digistore' ),
		'author'     => __( 'Sidebar: author card', 'digistore' ),
		'quotecard'  => __( 'Sidebar: quote card', 'digistore' ),
		'miniprods'  => __( 'Sidebar: more from author', 'digistore' ),
		'share'      => __( 'Sidebar: share card', 'digistore' ),
		'related'    => __( 'Related products', 'digistore' ),
		'mobilebar'  => __( 'Mobile sticky buy bar', 'digistore' ),
		'cta'        => __( 'Bottom CTA banner', 'digistore' ),
	);
}

/**
 * Is a product-page section visible? Product meta overrides Customizer global.
 */
function digistore_ppo_visible( $section, $post_id = 0 ) {
	if ( ! $post_id ) {
		$post_id = get_the_ID();
	}
	$mode = get_post_meta( $post_id, '_dsp_sec_' . $section, true );
	if ( 'show' === $mode ) {
		return true;
	}
	if ( 'hide' === $mode ) {
		return false;
	}
	return (bool) get_theme_mod( 'digistore_sp_show_' . $section, true );
}

/**
 * Generic getter for product page options with default.
 */
function digistore_ppo( $key, $default = '', $post_id = 0 ) {
	if ( ! $post_id ) {
		$post_id = get_the_ID();
	}
	$val = get_post_meta( $post_id, '_dsp_' . $key, true );
	return ( '' === $val || array() === $val ) ? $default : $val;
}


/* ------------------------------------------------------------------ */
/* Metabox registration                                                */
/* ------------------------------------------------------------------ */

function digistore_ppo_add_box() {
	add_meta_box(
		'digistore_ppo',
		__( 'DigiStore — Product Page Options', 'digistore' ),
		'digistore_ppo_render',
		'product',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'digistore_ppo_add_box' );

function digistore_ppo_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'jquery-ui-sortable' );
	wp_enqueue_script(
		'digistore-ppo',
		DIGISTORE_URI . '/assets/js/admin-ppo.js',
		array( 'jquery', 'jquery-ui-sortable' ),
		DIGISTORE_VERSION,
		true
	);
	wp_enqueue_style(
		'digistore-ppo',
		DIGISTORE_URI . '/assets/css/admin-ppo.css',
		array(),
		DIGISTORE_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'digistore_ppo_admin_assets' );

/* ------------------------------------------------------------------ */
/* Render                                                              */
/* ------------------------------------------------------------------ */

function digistore_ppo_repeat_row( $type, $i, $row = array() ) {
	$g = function( $k, $d = '' ) use ( $row ) {
		return isset( $row[ $k ] ) ? $row[ $k ] : $d;
	};
	?>
	<div class="dsp-rep-row" data-type="<?php echo esc_attr( $type ); ?>">
		<span class="dsp-drag" title="<?php esc_attr_e( 'Drag to reorder', 'digistore' ); ?>">⠿</span>
		<div class="dsp-rep-fields">
			<?php if ( 'highlights' === $type ) : ?>
				<label><?php esc_html_e( 'Icon (FA class)', 'digistore' ); ?><input type="text" name="dsp[highlights][<?php echo esc_attr( $i ); ?>][icon]" value="<?php echo esc_attr( $g( 'icon', 'fa-solid fa-bolt' ) ); ?>" placeholder="fa-solid fa-bolt"></label>
				<label><?php esc_html_e( 'Label', 'digistore' ); ?><input type="text" name="dsp[highlights][<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $g( 'label' ) ); ?>"></label>
				<label><?php esc_html_e( 'Value', 'digistore' ); ?><input type="text" name="dsp[highlights][<?php echo esc_attr( $i ); ?>][value]" value="<?php echo esc_attr( $g( 'value' ) ); ?>"></label>
			<?php elseif ( 'features' === $type ) : ?>
				<label><?php esc_html_e( 'Icon (FA class)', 'digistore' ); ?><input type="text" name="dsp[features][<?php echo esc_attr( $i ); ?>][icon]" value="<?php echo esc_attr( $g( 'icon', 'fa-solid fa-star' ) ); ?>" placeholder="fa-solid fa-star"></label>
				<label><?php esc_html_e( 'Title', 'digistore' ); ?><input type="text" name="dsp[features][<?php echo esc_attr( $i ); ?>][title]" value="<?php echo esc_attr( $g( 'title' ) ); ?>"></label>
				<label class="dsp-full"><?php esc_html_e( 'Description', 'digistore' ); ?><input type="text" name="dsp[features][<?php echo esc_attr( $i ); ?>][desc]" value="<?php echo esc_attr( $g( 'desc' ) ); ?>"></label>
			<?php elseif ( 'specs' === $type ) : ?>
				<label><?php esc_html_e( 'Label', 'digistore' ); ?><input type="text" name="dsp[specs][<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $g( 'label' ) ); ?>"></label>
				<label><?php esc_html_e( 'Value', 'digistore' ); ?><input type="text" name="dsp[specs][<?php echo esc_attr( $i ); ?>][value]" value="<?php echo esc_attr( $g( 'value' ) ); ?>"></label>
			<?php elseif ( 'changelog' === $type ) : ?>
				<label><?php esc_html_e( 'Version', 'digistore' ); ?><input type="text" name="dsp[changelog][<?php echo esc_attr( $i ); ?>][version]" value="<?php echo esc_attr( $g( 'version' ) ); ?>" placeholder="3.4.2"></label>
				<label><?php esc_html_e( 'Date', 'digistore' ); ?><input type="text" name="dsp[changelog][<?php echo esc_attr( $i ); ?>][date]" value="<?php echo esc_attr( $g( 'date' ) ); ?>" placeholder="12 Feb 2025"></label>
				<label><?php esc_html_e( 'Badge (e.g. Latest)', 'digistore' ); ?><input type="text" name="dsp[changelog][<?php echo esc_attr( $i ); ?>][badge]" value="<?php echo esc_attr( $g( 'badge' ) ); ?>"></label>
				<label class="dsp-full"><?php esc_html_e( 'Changes (one per line)', 'digistore' ); ?><textarea name="dsp[changelog][<?php echo esc_attr( $i ); ?>][items]" rows="3"><?php echo esc_textarea( $g( 'items' ) ); ?></textarea></label>
			<?php elseif ( 'faq' === $type ) : ?>
				<label class="dsp-full"><?php esc_html_e( 'Question', 'digistore' ); ?><input type="text" name="dsp[faq][<?php echo esc_attr( $i ); ?>][q]" value="<?php echo esc_attr( $g( 'q' ) ); ?>"></label>
				<label class="dsp-full"><?php esc_html_e( 'Answer', 'digistore' ); ?><textarea name="dsp[faq][<?php echo esc_attr( $i ); ?>][a]" rows="2"><?php echo esc_textarea( $g( 'a' ) ); ?></textarea></label>
			<?php endif; ?>
		</div>
		<button type="button" class="button dsp-remove"><?php esc_html_e( 'Remove', 'digistore' ); ?></button>
	</div>
	<?php
}

function digistore_ppo_render( $post ) {
	wp_nonce_field( 'digistore_ppo_save', 'digistore_ppo_nonce' );
	$id = $post->ID;
	$readiness = function_exists( 'digistore_product_readiness' ) ? digistore_product_readiness( $id ) : array();
	if ( $readiness ) :
		?>
		<div class="notice notice-warning inline dsp-readiness" style="margin:0 0 16px">
			<p><strong><?php esc_html_e( 'Product readiness', 'digistore' ); ?></strong></p>
			<ul style="margin:6px 0 8px 20px;list-style:disc">
				<?php foreach ( $readiness as $warning ) : ?>
					<li><?php echo esc_html( $warning ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	endif;
	$get = function( $k, $d = '' ) use ( $id ) {
		$v = get_post_meta( $id, '_dsp_' . $k, true );
		return '' === $v ? $d : $v;
	};
	$sec = function( $s ) use ( $id ) {
		return get_post_meta( $id, '_dsp_sec_' . $s, true );
	};
	$repeaters = array(
		'highlights' => __( 'Highlights (strip under title)', 'digistore' ),
		'features'   => __( 'Key features (grid cards)', 'digistore' ),
		'specs'      => __( 'Specifications (extra rows)', 'digistore' ),
		'changelog'  => __( 'Changelog (versions)', 'digistore' ),
		'faq'        => __( 'Product FAQ', 'digistore' ),
	);
	?>
	<div class="dsp-ppo">
		<div class="dsp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Product page options', 'digistore' ); ?>">
			<button type="button" class="dsp-tab is-active" data-tab="hero" role="tab"><?php esc_html_e( 'Hero & Buy Box', 'digistore' ); ?></button>
			<button type="button" class="dsp-tab" data-tab="content" role="tab"><?php esc_html_e( 'Page Content', 'digistore' ); ?></button>
			<button type="button" class="dsp-tab" data-tab="sidebar" role="tab"><?php esc_html_e( 'Sidebar', 'digistore' ); ?></button>
			<button type="button" class="dsp-tab" data-tab="health" role="tab"><?php esc_html_e( 'Health & Version', 'digistore' ); ?></button>
			<button type="button" class="dsp-tab" data-tab="visibility" role="tab"><?php esc_html_e( 'Visibility', 'digistore' ); ?></button>
		</div>
		<div class="dsp-panel is-active" data-panel="hero" role="tabpanel">
			<p class="description dsp-panel-desc"><?php esc_html_e( 'Top of the product page: gallery badges, deal countdown, support add-on, rating row and buttons.', 'digistore' ); ?></p>
		<h3><?php esc_html_e( 'Badges, deal & support add-on', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<label><?php esc_html_e( 'Badge 1 text', 'digistore' ); ?><input type="text" name="dsp[badge1_text]" value="<?php echo esc_attr( $get( 'badge1_text' ) ); ?>" placeholder="Best seller"></label>
			<label><?php esc_html_e( 'Badge 1 style', 'digistore' ); ?>
				<select name="dsp[badge1_type]">
					<?php foreach ( array( 'hot' => 'Hot (red)', 'sale' => 'Sale (brand)', 'best' => 'Best (amber)', 'new' => 'New (mint)' ) as $v => $l ) : ?>
						<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $get( 'badge1_type', 'hot' ), $v ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Badge 2 text (e.g. -38%)', 'digistore' ); ?><input type="text" name="dsp[badge2_text]" value="<?php echo esc_attr( $get( 'badge2_text' ) ); ?>"></label>
			<label><?php esc_html_e( 'Deal ends (YYYY-MM-DD HH:MM, empty = follow Woo sale schedule)', 'digistore' ); ?><input type="text" name="dsp[deal_ends]" value="<?php echo esc_attr( $get( 'deal_ends' ) ); ?>" placeholder="2026-12-31 23:59"></label>
			<label class="dsp-full"><?php esc_html_e( 'Deal text', 'digistore' ); ?><input type="text" name="dsp[deal_text]" value="<?php echo esc_attr( $get( 'deal_text' ) ); ?>"></label>
			<label><?php esc_html_e( 'Support add-on title', 'digistore' ); ?><input type="text" name="dsp[addon_title]" value="<?php echo esc_attr( $get( 'addon_title' ) ); ?>"></label>
			<label><?php esc_html_e( 'Support add-on price', 'digistore' ); ?><input type="number" step="any" min="0" name="dsp[addon_price]" value="<?php echo esc_attr( $get( 'addon_price' ) ); ?>"></label>
			<label class="dsp-full"><?php esc_html_e( 'Support add-on description', 'digistore' ); ?><input type="text" name="dsp[addon_desc]" value="<?php echo esc_attr( $get( 'addon_desc' ) ); ?>"></label>
		</div>

		<h3><?php esc_html_e( 'Hero social proof (empty = automatic from WooCommerce)', 'digistore' ); ?></h3>
		<?php
		$auto_social = function_exists( 'digistore_product_social' ) ? digistore_product_social( $id ) : array( 'rating' => 0, 'rcount' => 0, 'sales' => 0 );
		?>
		<p class="description"><?php printf( esc_html__( 'Automatic right now: rating %1$s · %2$s reviews · %3$s sales.', 'digistore' ), esc_html( number_format( (float) $auto_social['rating'], 1 ) ), esc_html( number_format_i18n( (int) $auto_social['rcount'] ) ), esc_html( number_format_i18n( (int) $auto_social['sales'] ) ) ); ?></p>
		<div class="dsp-grid">
			<label><?php esc_html_e( 'Rating override (0-5)', 'digistore' ); ?><input type="number" step="0.1" min="0" max="5" name="dsp[rating]" value="<?php echo esc_attr( $get( 'rating' ) ); ?>" placeholder="4.8"></label>
			<label><?php esc_html_e( 'Reviews count override', 'digistore' ); ?><input type="number" step="1" min="0" name="dsp[reviews]" value="<?php echo esc_attr( $get( 'reviews' ) ); ?>" placeholder="132"></label>
			<label><?php esc_html_e( 'Sales count override', 'digistore' ); ?><input type="number" step="1" min="0" name="dsp[sales]" value="<?php echo esc_attr( $get( 'sales' ) ); ?>" placeholder="1240"></label>
		</div>

		<h3><?php esc_html_e( 'Links', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<label><?php esc_html_e( 'Live demo URL', 'digistore' ); ?><input type="url" name="dsp[demo_url]" value="<?php echo esc_url( $get( 'demo_url' ) ); ?>"></label>
			<label><?php esc_html_e( 'Documentation URL', 'digistore' ); ?><input type="url" name="dsp[docs_url]" value="<?php echo esc_url( $get( 'docs_url' ) ); ?>"></label>
			<label><?php esc_html_e( 'Support / author URL', 'digistore' ); ?><input type="url" name="dsp[support_url]" value="<?php echo esc_url( $get( 'support_url' ) ); ?>"></label>
			<label><?php esc_html_e( 'Author profile URL', 'digistore' ); ?><input type="url" name="dsp[author_profile]" value="<?php echo esc_url( $get( 'author_profile' ) ); ?>"></label>
		</div>

		</div>
		<div class="dsp-panel" data-panel="content" role="tabpanel">
			<p class="description dsp-panel-desc"><?php esc_html_e( 'Blocks under the title, shown in the Customizer order. Empty Features / Specs / Changelog rows stay hidden automatically.', 'digistore' ); ?></p>
		<h3><?php esc_html_e( 'Support block', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<label class="dsp-full"><?php esc_html_e( 'Support intro', 'digistore' ); ?><textarea name="dsp[support_text]" rows="2"><?php echo esc_textarea( $get( 'support_text' ) ); ?></textarea></label>
			<label class="dsp-full"><?php esc_html_e( 'Support bullets (one per line)', 'digistore' ); ?><textarea name="dsp[support_bullets]" rows="3"><?php echo esc_textarea( $get( 'support_bullets' ) ); ?></textarea></label>
			<label class="dsp-full"><?php esc_html_e( 'Support note', 'digistore' ); ?><textarea name="dsp[support_note]" rows="2"><?php echo esc_textarea( $get( 'support_note' ) ); ?></textarea></label>
		</div>

		<?php foreach ( $repeaters as $type => $title ) :
			$rows = get_post_meta( $id, '_dsp_' . $type, true );
			if ( ! is_array( $rows ) ) {
				$rows = array();
			}
			?>
			<h3><?php echo esc_html( $title ); ?></h3>
			<div class="dsp-rep" data-type="<?php echo esc_attr( $type ); ?>">
				<?php foreach ( $rows as $i => $row ) {
					digistore_ppo_repeat_row( $type, $i, is_array( $row ) ? $row : array() );
				} ?>
			</div>
			<button type="button" class="button dsp-add" data-type="<?php echo esc_attr( $type ); ?>"><?php esc_html_e( '+ Add row', 'digistore' ); ?></button>
		<?php endforeach; ?>
		</div>
		<div class="dsp-panel" data-panel="sidebar" role="tabpanel">
			<p class="description dsp-panel-desc"><?php esc_html_e( 'Right-hand rail cards next to the content.', 'digistore' ); ?></p>
		<h3><?php esc_html_e( 'Author card (sidebar)', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<label><?php esc_html_e( 'Author name', 'digistore' ); ?><input type="text" name="dsp[author_name]" value="<?php echo esc_attr( $get( 'author_name' ) ); ?>"></label>
			<label><?php esc_html_e( 'Author role line', 'digistore' ); ?><input type="text" name="dsp[author_role]" value="<?php echo esc_attr( $get( 'author_role' ) ); ?>"></label>
			<label><?php esc_html_e( 'Items count', 'digistore' ); ?><input type="text" name="dsp[author_items]" value="<?php echo esc_attr( $get( 'author_items' ) ); ?>"></label>
			<label><?php esc_html_e( 'Sales count', 'digistore' ); ?><input type="text" name="dsp[author_sales]" value="<?php echo esc_attr( $get( 'author_sales' ) ); ?>"></label>
			<label><?php esc_html_e( 'Author rating', 'digistore' ); ?><input type="text" name="dsp[author_rating]" value="<?php echo esc_attr( $get( 'author_rating' ) ); ?>"></label>
			<label><?php esc_html_e( 'Avatar image', 'digistore' ); ?>
				<span class="dsp-media">
					<input type="hidden" class="dsp-avatar-id" name="dsp[author_avatar]" value="<?php echo esc_attr( $get( 'author_avatar' ) ); ?>">
					<span class="dsp-avatar-prev"><?php echo $get( 'author_avatar' ) ? wp_get_attachment_image( absint( $get( 'author_avatar' ) ), 'thumbnail' ) : ''; ?></span>
					<button type="button" class="button dsp-avatar-btn"><?php esc_html_e( 'Choose image', 'digistore' ); ?></button>
					<button type="button" class="button dsp-avatar-clear"><?php esc_html_e( 'Clear', 'digistore' ); ?></button>
				</span>
			</label>
			<label class="dsp-full"><?php esc_html_e( 'Quote card text (empty = hide)', 'digistore' ); ?><input type="text" name="dsp[quote_text]" value="<?php echo esc_attr( $get( 'quote_text' ) ); ?>"></label>
			<label><?php esc_html_e( 'Quote button text', 'digistore' ); ?><input type="text" name="dsp[quote_btn]" value="<?php echo esc_attr( $get( 'quote_btn' ) ); ?>"></label>
			<label><?php esc_html_e( 'Quote button URL', 'digistore' ); ?><input type="url" name="dsp[quote_url]" value="<?php echo esc_url( $get( 'quote_url' ) ); ?>"></label>
		</div>

		</div>
		<div class="dsp-panel" data-panel="health" role="tabpanel">
			<p class="description dsp-panel-desc"><?php esc_html_e( 'Single source of truth: the version below appears in the hero, specs and health section together.', 'digistore' ); ?></p>
		<h3><?php esc_html_e( 'Product health & status', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<label><?php esc_html_e( 'Current version (shared: hero, specs & health)', 'digistore' ); ?><input type="text" name="dsp[product_version]" value="<?php echo esc_attr( function_exists( 'dsh_version' ) ? dsh_version( $id ) : $get( 'product_version' ) ); ?>" placeholder="3.4.2"></label>
			<label><?php esc_html_e( 'Files included (specs row)', 'digistore' ); ?><input type="text" name="dsp[files_included]" value="<?php echo esc_attr( get_post_meta( $id, '_product_files_included', true ) ); ?>" placeholder="PHP, CSS, JS, Documentation"></label>
		</div>

		<h3><?php esc_html_e( 'Product health details', 'digistore' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Version and files above are shared everywhere. Documentation URL below reuses the Links field when empty.', 'digistore' ); ?></p>
		<div class="dsp-grid">
			<?php
			$hvals = function_exists( 'dsh_get' ) ? dsh_get( $id ) : array();
			$hfields = function_exists( 'dsh_fields' ) ? dsh_fields() : array();
			foreach ( $hfields as $hkey => $hdef ) :
				if ( 'version' === $hkey ) {
					continue; // Canonical version lives in the Specifications box above.
				}
				$hval = isset( $hvals[ $hkey ] ) ? $hvals[ $hkey ] : '';
				?>
				<label>
					<?php echo esc_html( $hdef['label'] ); ?>
					<?php if ( 'select' === $hdef['type'] ) : ?>
						<select name="dsp_health[<?php echo esc_attr( $hkey ); ?>]">
							<?php foreach ( $hdef['options'] as $ov => $ol ) : ?>
								<option value="<?php echo esc_attr( $ov ); ?>" <?php selected( (string) $hval, (string) $ov ); ?>><?php echo esc_html( $ol ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( 'number' === $hdef['type'] ) : ?>
						<input type="number" min="0" name="dsp_health[<?php echo esc_attr( $hkey ); ?>]" value="<?php echo esc_attr( $hval ); ?>">
					<?php elseif ( 'date' === $hdef['type'] ) : ?>
						<input type="date" name="dsp_health[<?php echo esc_attr( $hkey ); ?>]" value="<?php echo esc_attr( $hval ); ?>">
					<?php elseif ( 'url' === $hdef['type'] ) : ?>
						<input type="url" name="dsp_health[<?php echo esc_attr( $hkey ); ?>]" value="<?php echo esc_url( $hval ); ?>">
					<?php else : ?>
						<input type="text" name="dsp_health[<?php echo esc_attr( $hkey ); ?>]" value="<?php echo esc_attr( $hval ); ?>">
					<?php endif; ?>
				</label>
			<?php endforeach; ?>
		</div>

		</div>
		<div class="dsp-panel" data-panel="visibility" role="tabpanel">
			<p class="description dsp-panel-desc"><?php esc_html_e( 'Per-product overrides for Customizer → Single Product. Global = follow the Customizer switch.', 'digistore' ); ?></p>
		<h3><?php esc_html_e( 'Section visibility (overrides Customizer)', 'digistore' ); ?></h3>
		<div class="dsp-grid">
			<?php foreach ( digistore_ppo_sections() as $key => $label ) :
				$cur = $sec( $key );
				?>
				<label class="dsp-sec"><span><?php echo esc_html( $label ); ?></span>
					<select name="dsp_sec[<?php echo esc_attr( $key ); ?>]">
						<option value="global" <?php selected( $cur, 'global' ); ?>><?php esc_html_e( 'Global', 'digistore' ); ?></option>
						<option value="show" <?php selected( $cur, 'show' ); ?>><?php esc_html_e( 'Show', 'digistore' ); ?></option>
						<option value="hide" <?php selected( $cur, 'hide' ); ?>><?php esc_html_e( 'Hide', 'digistore' ); ?></option>
					</select>
				</label>
			<?php endforeach; ?>
		</div>

		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* Save                                                                */
/* ------------------------------------------------------------------ */

function digistore_ppo_save( $post_id ) {
	if ( ! isset( $_POST['digistore_ppo_nonce'] ) || ! wp_verify_nonce( $_POST['digistore_ppo_nonce'], 'digistore_ppo_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'product' !== get_post_type( $post_id ) ) {
		return;
	}

	// Section visibility.
	if ( isset( $_POST['dsp_sec'] ) && is_array( $_POST['dsp_sec'] ) ) {
		foreach ( digistore_ppo_sections() as $key => $label ) {
			$val = isset( $_POST['dsp_sec'][ $key ] ) ? sanitize_key( $_POST['dsp_sec'][ $key ] ) : 'global';
			if ( ! in_array( $val, array( 'global', 'show', 'hide' ), true ) ) {
				$val = 'global';
			}
			if ( 'global' === $val ) {
				delete_post_meta( $post_id, '_dsp_sec_' . $key );
			} else {
				update_post_meta( $post_id, '_dsp_sec_' . $key, $val );
			}
		}
	}

	$text_fields = array( 'badge1_text', 'badge1_type', 'badge2_text', 'deal_text', 'addon_title', 'addon_desc', 'author_name', 'author_role', 'author_items', 'author_sales', 'author_rating', 'quote_text', 'quote_btn' );
	$url_fields  = array( 'demo_url', 'docs_url', 'support_url', 'author_profile', 'quote_url' );
	$area_fields = array( 'support_text', 'support_bullets', 'support_note' );
	$num_fields  = array( 'addon_price' );

	$dsp = isset( $_POST['dsp'] ) && is_array( $_POST['dsp'] ) ? wp_unslash( $_POST['dsp'] ) : array();

	// Canonical version (shared by hero, specs, health, notifications).
	if ( array_key_exists( 'product_version', $dsp ) ) {
		$ver = digistore_validate_product_version( $dsp['product_version'] );
		$release_managed = function_exists( 'dsd_latest' ) && dsd_latest( $post_id );
		if ( ! $release_managed ) {
			'' === $ver ? delete_post_meta( $post_id, '_product_version' ) : update_post_meta( $post_id, '_product_version', $ver );
		}
	}

	// Files included (legacy specs row, shared).
	$files_inc = isset( $dsp['files_included'] ) ? sanitize_text_field( $dsp['files_included'] ) : '';
	'' === $files_inc ? delete_post_meta( $post_id, '_product_files_included' ) : update_post_meta( $post_id, '_product_files_included', $files_inc );

	// Hero social proof overrides (empty = automatic from WooCommerce).
	$rating_ov = isset( $dsp['rating'] ) && '' !== $dsp['rating'] ? max( 0, min( 5, (float) $dsp['rating'] ) ) : '';
	'' === $rating_ov ? delete_post_meta( $post_id, '_dsp_rating' ) : update_post_meta( $post_id, '_dsp_rating', $rating_ov );
	$reviews_raw = isset( $dsp['reviews'] ) ? (string) $dsp['reviews'] : '';
	'' === $reviews_raw ? delete_post_meta( $post_id, '_dsp_reviews' ) : update_post_meta( $post_id, '_dsp_reviews', max( 0, absint( $reviews_raw ) ) );
	$sales_raw = isset( $dsp['sales'] ) ? (string) $dsp['sales'] : '';
	'' === $sales_raw ? delete_post_meta( $post_id, '_dsp_sales' ) : update_post_meta( $post_id, '_dsp_sales', max( 0, absint( $sales_raw ) ) );

	foreach ( $text_fields as $f ) {
		$v = isset( $dsp[ $f ] ) ? sanitize_text_field( $dsp[ $f ] ) : '';
		if ( 'badge1_type' === $f && ! in_array( $v, array( 'hot', 'sale', 'best', 'new' ), true ) ) {
			$v = 'hot';
		}
		'' === $v ? delete_post_meta( $post_id, '_dsp_' . $f ) : update_post_meta( $post_id, '_dsp_' . $f, $v );
	}
	foreach ( $url_fields as $f ) {
		$v = isset( $dsp[ $f ] ) ? esc_url_raw( $dsp[ $f ] ) : '';
		'' === $v ? delete_post_meta( $post_id, '_dsp_' . $f ) : update_post_meta( $post_id, '_dsp_' . $f, $v );
	}
	foreach ( $area_fields as $f ) {
		$v = isset( $dsp[ $f ] ) ? sanitize_textarea_field( $dsp[ $f ] ) : '';
		'' === $v ? delete_post_meta( $post_id, '_dsp_' . $f ) : update_post_meta( $post_id, '_dsp_' . $f, $v );
	}
	foreach ( $num_fields as $f ) {
		$v = isset( $dsp[ $f ] ) && '' !== $dsp[ $f ] ? floatval( $dsp[ $f ] ) : '';
		'' === $v ? delete_post_meta( $post_id, '_dsp_' . $f ) : update_post_meta( $post_id, '_dsp_' . $f, $v );
	}

	$deal = isset( $dsp['deal_ends'] ) ? sanitize_text_field( $dsp['deal_ends'] ) : '';
	if ( '' !== $deal && false === strtotime( $deal ) ) {
		$deal = '';
	}
	'' === $deal ? delete_post_meta( $post_id, '_dsp_deal_ends' ) : update_post_meta( $post_id, '_dsp_deal_ends', $deal );

	$avatar = isset( $dsp['author_avatar'] ) ? absint( $dsp['author_avatar'] ) : 0;
	$avatar ? update_post_meta( $post_id, '_dsp_author_avatar', $avatar ) : delete_post_meta( $post_id, '_dsp_author_avatar' );

	// Product health fields (validated per type; version is canonical and
	// lives in the version field above, so it is skipped here to avoid wipes).
	if ( function_exists( 'dsh_fields' ) ) {
		$health = isset( $_POST['dsp_health'] ) && is_array( $_POST['dsp_health'] ) ? wp_unslash( $_POST['dsp_health'] ) : array();
		foreach ( dsh_fields() as $hkey => $hdef ) {
			if ( 'version' === $hkey ) {
				continue;
			}
			$raw = isset( $health[ $hkey ] ) ? $health[ $hkey ] : '';
			$v   = '';
			switch ( $hdef['type'] ) {
				case 'number':
					$v = max( 0, absint( $raw ) );
					$v = (string) $v;
					break;
				case 'date':
					$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? sanitize_text_field( $raw ) : '';
					break;
				case 'url':
					$v = esc_url_raw( $raw );
					break;
				case 'select':
					$v = sanitize_key( $raw );
					if ( ! isset( $hdef['options'][ $v ] ) ) {
						$v = '';
					}
					break;
				default:
					$v = sanitize_text_field( $raw );
			}
			if ( '' === $v && 'known_issues' === $hkey ) {
				$v = '0';
			}
			'' === $v ? delete_post_meta( $post_id, $hdef['meta'] ) : update_post_meta( $post_id, $hdef['meta'], $v );
		}
		if ( '' !== dsh_version( $post_id ) && '' === get_post_meta( $post_id, '_dsp_health_last_updated', true ) ) {
			update_post_meta( $post_id, '_dsp_health_last_updated', gmdate( 'Y-m-d' ) );
		}
	}

	// Repeaters.
	$reps = array(
		'highlights' => array( 'icon' => 'text', 'label' => 'text', 'value' => 'text' ),
		'features'   => array( 'icon' => 'text', 'title' => 'text', 'desc' => 'text' ),
		'specs'      => array( 'label' => 'text', 'value' => 'text' ),
		'changelog'  => array( 'version' => 'text', 'date' => 'text', 'badge' => 'text', 'items' => 'area' ),
		'faq'        => array( 'q' => 'text', 'a' => 'area' ),
	);
	foreach ( $reps as $type => $cols ) {
		$rows = array();
		if ( isset( $dsp[ $type ] ) && is_array( $dsp[ $type ] ) ) {
			foreach ( $dsp[ $type ] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$clean = array();
				$empty = true;
				foreach ( $cols as $col => $kind ) {
					$v = isset( $row[ $col ] ) ? $row[ $col ] : '';
					$v = ( 'area' === $kind ) ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
					if ( '' !== $v ) {
						$empty = false;
					}
					$clean[ $col ] = $v;
				}
				if ( ! $empty ) {
					$rows[] = $clean;
				}
			}
		}
		empty( $rows ) ? delete_post_meta( $post_id, '_dsp_' . $type ) : update_post_meta( $post_id, '_dsp_' . $type, $rows );
	}
}
add_action( 'save_post', 'digistore_ppo_save' );
