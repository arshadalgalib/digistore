<?php
/**
 * DigiStore — Navigation walkers & menu filters.
 *
 * Renders WP menus with the theme's interactive markup:
 *  - Desktop: .nav__item / .nav__link + hover/click dropdowns (.sub-menu)
 *    and opt-in mega panels (add the "mega" CSS class to a top-level item).
 *  - Mobile drawer: accordion rows with toggle buttons (.mnav__sub).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'DigiStore_Desktop_Walker' ) ) :
	/**
	 * Desktop primary navigation walker.
	 */
	class DigiStore_Desktop_Walker extends Walker_Nav_Menu {
		/**
		 * Whether the current top-level parent wants a mega panel.
		 *
		 * @var bool
		 */
		protected $mega_parent = false;

		/**
		 * Start a submenu level.
		 */
		public function start_lvl( &$output, $depth = 0, $args = null ) {
			$indent = str_repeat( "\t", $depth );
			if ( 0 === $depth && $this->mega_parent ) {
				// Mega panel: children become columns.
				$output .= "\n$indent<div class=\"mega\" role=\"presentation\"><ul class=\"mega__grid\">\n";
			} elseif ( 0 === $depth ) {
				$output .= "\n$indent<ul class=\"sub-menu\">\n";
			} else {
				// Nested flyout (also inside mega columns).
				$output .= "\n$indent<ul class=\"sub-menu sub-menu--nested\">\n";
			}
		}

		/**
		 * End a submenu level.
		 */
		public function end_lvl( &$output, $depth = 0, $args = null ) {
			$indent = str_repeat( "\t", $depth );
			if ( 0 === $depth && $this->mega_parent ) {
				$output .= "$indent</ul></div>\n";
			} else {
				$output .= "$indent</ul>\n";
			}
		}

		/**
		 * Start an element.
		 */
		public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
			$item = $data_object;

			$indent = ( $depth ) ? str_repeat( "\t", $depth ) : '';

			$classes = empty( $item->classes ) ? array() : (array) $item->classes;
			$classes = array_map( 'sanitize_html_class', array_filter( $classes ) );

			// Core adds `menu-item-has-children` while sorting the menu; it is
			// reliable, whereas $args->has_children is not always populated.
			$has_children = in_array( 'menu-item-has-children', $classes, true ) || ! empty( $args->has_children );
			$is_mega      = ( 0 === $depth ) && ( in_array( 'mega', $classes, true ) || in_array( 'mega-menu', $classes, true ) );

			if ( 0 === $depth ) {
				$this->mega_parent = $is_mega;
				$classes[]         = 'nav__item';
				if ( $has_children ) {
					$classes[] = 'nav__item--parent';
				}
				if ( $is_mega ) {
					$classes[] = 'nav__item--mega';
				}
			} elseif ( 1 === $depth && $this->mega_parent ) {
				$classes[] = 'mega__col';
			} else {
				$classes[] = 'sub-menu__item';
			}

			// Drop the opt-in marker classes from the rendered class list.
			$classes = array_diff( $classes, array( 'mega', 'mega-menu' ) );

			$class_names = implode( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ) );
			$class_names = $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '';

			$id = apply_filters( 'nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args, $depth );
			$id = $id ? ' id="' . esc_attr( $id ) . '"' : '';

			$output .= $indent . '<li' . $id . $class_names . '>';

			$atts           = array();
			$atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
			$atts['target'] = ! empty( $item->target ) ? $item->target : '';
			if ( '_blank' === $atts['target'] && empty( $item->xfn ) ) {
				$atts['rel'] = 'noopener';
			} else {
				$atts['rel'] = ! empty( $item->xfn ) ? $item->xfn : '';
			}
			$atts['href'] = ! empty( $item->url ) ? $item->url : '';

			if ( 0 === $depth ) {
				$atts['class'] = 'nav__link';
			} elseif ( 1 === $depth && $this->mega_parent ) {
				$atts['class'] = 'mega__title';
			} elseif ( $depth >= 2 && $this->mega_parent ) {
				$atts['class'] = 'mega__sublink';
			} else {
				$atts['class'] = 'drop__link';
			}

			if ( $has_children ) {
				$atts['aria-haspopup'] = 'true';
				$atts['aria-expanded'] = 'false';
			}

			$atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args, $depth );

			$attributes = '';
			foreach ( $atts as $attr => $value ) {
				if ( '' === $value && 'href' !== $attr ) {
					continue;
				}
				$value       = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}

			$title = apply_filters( 'the_title', $item->title, $item->ID );
			$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth );

			$item_output  = isset( $args->before ) ? $args->before : '';
			$item_output .= '<a' . $attributes . '>';
			$item_output .= isset( $args->link_before ) ? $args->link_before : '';

			if ( 1 === $depth && $this->mega_parent ) {
				$item_output .= '<span class="mega__t">' . $title . '</span>';
				if ( ! empty( $item->description ) ) {
					$item_output .= '<span class="mega__d">' . esc_html( $item->description ) . '</span>';
				}
			} else {
				$item_output .= $title;
			}

			if ( $has_children && 0 === $depth ) {
				$item_output .= ' <i class="fa-solid fa-chevron-down nav__chev" aria-hidden="true"></i>';
			} elseif ( $has_children ) {
				$item_output .= ' <i class="fa-solid fa-chevron-right nav__chev" aria-hidden="true"></i>';
			}

			$item_output .= isset( $args->link_after ) ? $args->link_after : '';
			$item_output .= '</a>';
			$item_output .= isset( $args->after ) ? $args->after : '';

			$output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $item, $depth, $args );
		}
	}
endif;

if ( ! class_exists( 'DigiStore_Mobile_Walker' ) ) :
	/**
	 * Mobile drawer accordion walker.
	 */
	class DigiStore_Mobile_Walker extends Walker_Nav_Menu {
		/**
		 * Start a submenu level.
		 */
		public function start_lvl( &$output, $depth = 0, $args = null ) {
			$indent  = str_repeat( "\t", $depth );
			$output .= "\n$indent<ul class=\"mnav__sub\">\n";
		}

		/**
		 * Start an element.
		 */
		public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
			$item = $data_object;

			$indent = ( $depth ) ? str_repeat( "\t", $depth ) : '';

			$classes = empty( $item->classes ) ? array() : (array) $item->classes;
			$classes = array_map( 'sanitize_html_class', array_filter( $classes ) );

			$has_children = in_array( 'menu-item-has-children', $classes, true ) || ! empty( $args->has_children );

			$classes[] = 'mnav__row';
			if ( $has_children ) {
				$classes[] = 'mnav__row--parent';
			}

			$class_names = implode( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ) );
			$class_names = $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '';

			$id = apply_filters( 'nav_menu_item_id', 'm-menu-item-' . $item->ID, $item, $args, $depth );
			$id = $id ? ' id="' . esc_attr( $id ) . '"' : '';

			$output .= $indent . '<li' . $id . $class_names . '>';

			$atts           = array();
			$atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
			$atts['target'] = ! empty( $item->target ) ? $item->target : '';
			if ( '_blank' === $atts['target'] && empty( $item->xfn ) ) {
				$atts['rel'] = 'noopener';
			} else {
				$atts['rel'] = ! empty( $item->xfn ) ? $item->xfn : '';
			}
			$atts['href']  = ! empty( $item->url ) ? $item->url : '';
			$atts['class'] = 0 === $depth ? 'm-link m-link--top' : 'm-link m-link--sub';

			$atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args, $depth );

			$attributes = '';
			foreach ( $atts as $attr => $value ) {
				if ( '' === $value && 'href' !== $attr ) {
					continue;
				}
				$value       = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}

			$title = apply_filters( 'the_title', $item->title, $item->ID );
			$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth );

			$item_output  = isset( $args->before ) ? $args->before : '';
			$item_output .= '<a' . $attributes . '>';
			$item_output .= isset( $args->link_before ) ? $args->link_before : '';
			$item_output .= $title;
			if ( ! $has_children ) {
				$item_output .= ' <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>';
			}
			$item_output .= isset( $args->link_after ) ? $args->link_after : '';
			$item_output .= '</a>';

			if ( $has_children ) {
				/* translators: %s: menu item title. */
				$label        = sprintf( __( 'Toggle submenu for %s', 'digistore' ), wp_strip_all_tags( $title ) );
				$item_output .= '<button type="button" class="mnav__toggle" aria-expanded="false" aria-label="' . esc_attr( $label ) . '"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>';
			}

			$item_output .= isset( $args->after ) ? $args->after : '';

			$output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $item, $depth, $args );
		}
	}
endif;

/**
 * Add aria-current to the active primary menu link.
 */
function digistore_nav_aria_current( $atts, $item, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;
		if ( in_array( 'current-menu-item', $classes, true ) ) {
			$atts['aria-current'] = 'page';
		}
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'digistore_nav_aria_current', 10, 3 );
