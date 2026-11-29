<?php
/**
 * DigiStore — Widget Areas
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register widget area.
 */
function digistore_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Blog Sidebar', 'digistore' ),
			'id'            => 'sidebar-blog',
			'description'   => esc_html__( 'Add widgets here to appear in your blog sidebar.', 'digistore' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h4 class="widget-title">',
			'after_title'   => '</h4>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer Col 1 (About & Social)', 'digistore' ),
			'id'            => 'footer-1',
			'description'   => esc_html__( 'Widgets in footer column 1.', 'digistore' ),
			'before_widget' => '<div id="%1$s" class="fcol-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h5>',
			'after_title'   => '</h5>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer Col 2 (Products)', 'digistore' ),
			'id'            => 'footer-2',
			'description'   => esc_html__( 'Widgets in footer column 2.', 'digistore' ),
			'before_widget' => '<div id="%1$s" class="fcol-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h5>',
			'after_title'   => '</h5>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer Col 3 (Services)', 'digistore' ),
			'id'            => 'footer-3',
			'description'   => esc_html__( 'Widgets in footer column 3.', 'digistore' ),
			'before_widget' => '<div id="%1$s" class="fcol-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h5>',
			'after_title'   => '</h5>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer Col 4 (Company)', 'digistore' ),
			'id'            => 'footer-4',
			'description'   => esc_html__( 'Widgets in footer column 4.', 'digistore' ),
			'before_widget' => '<div id="%1$s" class="fcol-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h5>',
			'after_title'   => '</h5>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer Col 5 (Support)', 'digistore' ),
			'id'            => 'footer-5',
			'description'   => esc_html__( 'Widgets in footer column 5.', 'digistore' ),
			'before_widget' => '<div id="%1$s" class="fcol-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h5>',
			'after_title'   => '</h5>',
		)
	);
}
add_action( 'widgets_init', 'digistore_widgets_init' );
