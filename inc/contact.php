<?php
/**
 * DigiStore — Contact Page system.
 *
 * Dynamic content helpers + Customizer controls + secure AJAX form handling
 * for the "Contact Page" template (page-contact.php).
 *
 * Everything visible on the Contact page is editable from
 * Appearance > Customize > DigiStore Theme Options > Contact Page *.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Sanitizers                                                          */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_sanitize_icon' ) ) {
	/**
	 * Icon value: Font Awesome classes ("fa-solid fa-envelope") or an emoji.
	 */
	function digistore_sanitize_icon( $input ) {
		$input = sanitize_text_field( (string) $input );
		$input = str_replace( array( '<', '>', '"' ), '', $input );
		if ( false !== strpos( $input, 'fa-' ) ) {
			$input = preg_replace( '/[^a-zA-Z0-9 \-_]/', '', $input );
		}
		return substr( $input, 0, 60 );
	}
}

if ( ! function_exists( 'digistore_sanitize_contact_order' ) ) {
	/**
	 * Comma list of visible section tokens, in a valid, unique order.
	 */
	function digistore_sanitize_contact_order( $input ) {
		$valid  = array( 'hero', 'form', 'map', 'faq', 'cta' );
		$tokens = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $input ) ) ) );
		$tokens = array_values( array_intersect( array_unique( $tokens ), $valid ) );
		return $tokens ? implode( ',', $tokens ) : 'hero,form,map,faq,cta';
	}
}

if ( ! function_exists( 'digistore_sanitize_contact_select' ) ) {
	/**
	 * Restrict a value to a whitelist (used by appearance/layout selects).
	 */
	function digistore_sanitize_contact_select( $input, $allowed, $fallback ) {
		$input = strtolower( trim( (string) $input ) );
		return in_array( $input, $allowed, true ) ? $input : $fallback;
	}
}

/* ------------------------------------------------------------------ */
/* Defaults (single source of truth)                                   */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_defaults' ) ) {
	function digistore_contact_defaults() {
		static $d = null;
		if ( null !== $d ) {
			return $d;
		}

		$d = array(
			/* ---- Layout / visibility ---- */
			'order'           => 'hero,form,map,faq,cta',
			'show_hero'       => true,
			'show_form'       => true,
			'show_map'        => true,
			'show_faq'        => true,
			'show_cta'        => true,
			'show_breadcrumb' => true,
			'show_channels'   => true,
			'show_rail'       => true,
			'channels_cols'   => 'auto',
			'rail_sticky'     => true,
			'rail_cols'       => 'auto',
			'faq_cols'        => 'auto',

			/* ---- Hero ---- */
			'hero_eyebrow'    => 'Get in touch',
			'hero_title'      => 'Let\'s <span class="u grad">start a conversation</span>',
			'hero_sub'        => 'Whether you need a custom quote, technical help or just have a question — we reply within <strong>2 hours</strong> on business days.',
			'crumb_home'      => 'Home',
			'crumb_current'   => 'Contact',

			/* ---- Channel cards (4) ---- */
			'ch1_show'        => true,
			'ch1_icon'        => 'fa-solid fa-envelope',
			'ch1_tone'        => 'brand',
			'ch1_title'       => 'Email us',
			'ch1_desc'        => 'For general inquiries, quotes & partnership requests',
			'ch1_link'        => 'hello@digistore.com',
			'ch1_url'         => 'mailto:hello@digistore.com',
			'ch1_avail'       => '',

			'ch2_show'        => true,
			'ch2_icon'        => 'fa-solid fa-comments',
			'ch2_tone'        => 'mint',
			'ch2_title'       => 'Live chat',
			'ch2_desc'        => 'Instant answers from a real human — no bots',
			'ch2_link'        => 'Open live chat',
			'ch2_url'         => '#contactForm',
			'ch2_avail'       => 'We\'re online now',

			'ch3_show'        => true,
			'ch3_icon'        => 'fa-solid fa-phone',
			'ch3_tone'        => 'amber',
			'ch3_title'       => 'Call us',
			'ch3_desc'        => 'Speak directly with our support or sales team',
			'ch3_link'        => '+1 (555) 123-4567',
			'ch3_url'         => 'tel:+15551234567',
			'ch3_avail'       => '',

			'ch4_show'        => true,
			'ch4_icon'        => 'fa-solid fa-life-ring',
			'ch4_tone'        => 'sky',
			'ch4_title'       => 'Help center',
			'ch4_desc'        => 'Browse 150+ articles, guides & video tutorials',
			'ch4_link'        => 'Visit knowledge base',
			'ch4_url'         => '#faq',
			'ch4_avail'       => '',

			/* ---- Form: headings ---- */
			'form_eyebrow'    => 'Contact form',
			'form_title'      => 'Send us a message',
			'form_note'       => 'All fields marked with <span class="req">*</span> are required. We reply within {reply_time}.',
			'subject_label'   => 'What can we help you with?',

			/* ---- Form: subject categories (routing) ---- */
			'subj1_show'      => true,
			'subj1_label'     => 'General inquiry',
			'subj1_icon'      => '💬',
			'subj1_email'     => '',
			'subj2_show'      => true,
			'subj2_label'     => 'Pre-sale question',
			'subj2_icon'      => '🛒',
			'subj2_email'     => '',
			'subj3_show'      => true,
			'subj3_label'     => 'Technical support',
			'subj3_icon'      => '🔧',
			'subj3_email'     => '',
			'subj4_show'      => true,
			'subj4_label'     => 'Custom development',
			'subj4_icon'      => '💻',
			'subj4_email'     => '',
			'subj5_show'      => true,
			'subj5_label'     => 'Research paper',
			'subj5_icon'      => '📝',
			'subj5_email'     => '',
			'subj6_show'      => true,
			'subj6_label'     => 'Translation',
			'subj6_icon'      => '🌐',
			'subj6_email'     => '',
			'subj7_show'      => true,
			'subj7_label'     => 'Partnership',
			'subj7_icon'      => '🤝',
			'subj7_email'     => '',
			'subj8_show'      => true,
			'subj8_label'     => 'Bug report',
			'subj8_icon'      => '🐛',
			'subj8_email'     => '',
			'subj9_show'      => true,
			'subj9_label'     => 'Order issue',
			'subj9_icon'      => '🧾',
			'subj9_email'     => '',

			/* ---- Form: labels / placeholders ---- */
			'lbl_first'       => 'First name',
			'lbl_last'        => 'Last name',
			'lbl_email'       => 'Email address',
			'lbl_phone'       => 'Phone',
			'lbl_msg'         => 'Your message',
			'lbl_order'       => 'Order ID or product name',
			'lbl_orders'      => 'Your recent orders',
			'lbl_products'    => 'Related product',
			'lbl_ref'         => 'Order / ticket reference',
			'ref_hint'        => 'Order number (#1042), ticket ID (TKT-XXXXXX) or product SKU — anything that helps us find you faster.',
			'privacy_text'    => 'I agree to the <a href="{privacy_url}">Privacy Policy</a>. DigiStore will use this information to respond to my inquiry.',
			'privacy_url'     => '#',
			'ph_first'        => 'James',
			'ph_last'         => 'Davis',
			'ph_email'        => 'james@company.com',
			'ph_phone'        => '+1 (555) 000-0000',
			'ph_order'        => 'DS-XXXX or product name',
			'ph_msg'          => 'Describe your question, issue or project requirements in as much detail as possible…',
			'hint_email'      => 'We\'ll reply to this address',
			'tag_optional'    => '(optional)',
			'tag_if_applies'  => '(if applicable)',
			'opt_none_orders' => '— Select an order —',
			'opt_none_prods'  => '— None —',
			'msg_min'         => 10,
			'msg_max'         => 3000,
			'show_counter'    => true,
			'counter_fmt'     => '{count} / {max} characters',
			'show_phone'      => true,

			/* ---- Form: anti-spam + submit ---- */
			'captcha_label'   => 'Quick human check',
			'submit_text'     => 'Send message',
			'security_note'   => 'Your data is encrypted and never shared. This form is protected by honeypot, time-check and math verification.',
			'wa_show'         => true,
			'wa_label'        => 'Chat on WhatsApp instead',
			'wa_msg'          => 'Hi, I need help regarding "{{subject}}".',

			/* ---- Form: validation messages ---- */
			'err_first'       => 'First name is required',
			'err_last'        => 'Last name is required',
			'err_email'       => 'Enter a valid email address',
			'err_msg'         => 'Please enter your message (min {min} characters)',
			'err_privacy'     => 'You must agree to the privacy policy',
			'err_captcha'     => 'Incorrect answer — please try again',
			'err_subject'     => 'Please choose what we can help you with',
			'err_fix'         => 'Please fix the highlighted fields',
			'err_slow'        => 'Please slow down — you submitted too quickly',
			'err_rate'        => 'You have reached the maximum number of submissions. Please try again later.',

			/* ---- Form: success ---- */
			'reply_time'      => '2 hours',
			'success_title'   => 'Message sent successfully!',
			'success_msg'     => 'Thank you, {name}. We\'ve received your "{subject}" inquiry and will respond to {email} within {reply_time}.',
			'success_ref'     => 'Ticket ID',
			'btn_home'        => 'Back to store',
			'btn_again'       => 'Send another',
			'toast_sent'      => 'Message sent! We\'ll reply within {reply_time}.',
			'copied_msg'      => 'Ticket ID copied',

			/* ---- Routing / anti-spam / mail ---- */
			'form_enable'     => true,
			'mail_to'         => '',
			'mail_prefix'     => 'New contact message',
			'store_ticket'    => true,
			'ticket_subjects' => 'support,order,bug',
			'min_seconds'     => 3,
			'rate_max'        => 5,
			'rate_window'     => 30,
			'captcha_enable'  => true,
			'honeypot_enable' => true,

			/* ---- Info rail: offices ---- */
			'offices_title'   => 'Our offices',
			'offices_icon'    => 'fa-solid fa-location-dot',
			'office1_show'    => true,
			'office1_name'    => 'San Francisco (HQ)',
			'office1_addr'    => "123 Market Street, Suite 400\nSan Francisco, CA 94105",
			'office1_icon'    => 'fa-solid fa-building',
			'office1_tone'    => 'brand',
			'office2_show'    => true,
			'office2_name'    => 'London',
			'office2_addr'    => "45 Clerkenwell Road, 3rd Floor\nLondon, EC1R 5BL, UK",
			'office2_icon'    => 'fa-solid fa-building',
			'office2_tone'    => 'sky',
			'office3_show'    => true,
			'office3_name'    => 'Dhaka',
			'office3_addr'    => "House 42, Road 11, Block D\nBanani, Dhaka 1213, BD",
			'office3_icon'    => 'fa-solid fa-building',
			'office3_tone'    => 'amber',

			/* ---- Info rail: business hours ---- */
			'hours_title'     => 'Business hours',
			'hours_icon'      => 'fa-solid fa-clock',
			'hours1_label'    => 'Monday – Friday',
			'hours1_value'    => '9 AM – 8 PM EST',
			'hours1_live'     => true,
			'hours2_label'    => 'Saturday',
			'hours2_value'    => '10 AM – 5 PM EST',
			'hours2_live'     => false,
			'hours3_label'    => 'Sunday',
			'hours3_value'    => 'Closed (email only)',
			'hours3_live'     => false,
			'hours4_label'    => 'Avg. reply time',
			'hours4_value'    => '< 2 hours',
			'hours4_live'     => false,

			/* ---- Info rail: social ---- */
			'social_title'    => 'Follow us',
			'social_icon'     => 'fa-solid fa-share-nodes',
			'social_x'        => '#',
			'social_fb'       => '#',
			'social_li'       => '#',
			'social_ig'       => '#',
			'social_yt'       => '#',
			'social_gh'       => '#',

			/* ---- Info rail: promo ---- */
			'promo_show'      => true,
			'promo_title'     => 'Need faster replies?',
			'promo_icon'      => 'fa-solid fa-headset',
			'promo_text'      => 'Professional & Enterprise members get priority replies within 30 minutes.',
			'promo_btn'       => 'View membership plans',
			'promo_url'       => '#pricing',

			/* ---- Map ---- */
			'map_eyebrow'     => 'Find us',
			'map_title'       => 'Visit our <span class="grad">headquarters</span>',
			'map_embed'       => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3153.0965!2d-122.4194!3d37.7749!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x80858064fa2e6795%3A0xf30d9c6fcdf5d5c3!2sSan%20Francisco%2C%20CA!5e0!3m2!1sen!2sus!4v1700000000000',
			'map_card_show'   => true,
			'map_card_title'  => 'DigiStore HQ',
			'map_card_addr'   => "123 Market Street, Suite 400\nSan Francisco, CA 94105",
			'map_dir_btn'     => 'Get directions',
			'map_dir_url'     => 'https://maps.google.com',

			/* ---- FAQ ---- */
			'faq_eyebrow'     => 'FAQ',
			'faq_title'       => 'Common <span class="grad">questions</span>',
			'faq_sub'         => 'Can\'t find your answer? Use the form above — we reply fast.',
			'faq1_q'          => 'How quickly do you respond?',
			'faq1_a'          => 'We typically respond within <b>2 hours</b> during business hours (Mon–Fri, 9 AM–8 PM EST). Weekend emails are answered by Monday morning.',
			'faq2_q'          => 'Can I get a custom quote?',
			'faq2_a'          => 'Yes! Select "Custom development" as your subject, describe your requirements, and we\'ll send a detailed written quote within 6 hours — completely free.',
			'faq3_q'          => 'How does research paper support work?',
			'faq3_a'          => 'We provide guidance, editing, formatting and methodology feedback. Choose "Research paper" and describe your needs — we\'ll assign a specialist within 24 hours.',
			'faq4_q'          => 'Which languages do you translate?',
			'faq4_a'          => '50+ languages including English, Spanish, French, German, Arabic, Chinese, Japanese, Hindi, Bengali, Portuguese and Russian. Certified translations available.',
			'faq5_q'          => 'How do I report a bug?',
			'faq5_a'          => 'Select "Bug report", include the product name/version, your WordPress/PHP version and steps to reproduce. Screenshots help. We triage all reports within 24 hours.',
			'faq6_q'          => 'Do you offer affiliate programs?',
			'faq6_a'          => 'Yes! We offer 30% recurring commissions. Select "Partnership" and tell us about your audience — we\'ll send details and a unique tracking link.',
			'faq7_q'          => '',
			'faq7_a'          => '',
			'faq8_q'          => '',
			'faq8_a'          => '',

			/* ---- CTA / newsletter ---- */
			'cta_eyebrow'     => 'Stay updated',
			'cta_title'       => 'New products, tips & deals',
			'cta_sub'         => 'Join 1,200+ creators. About twice a month, never spam.',
			'cta_ph'          => 'you@company.com',
			'cta_btn'         => 'Subscribe',
			'cta_t1'          => 'No spam',
			'cta_t2'          => 'GDPR',
			'cta_t3'          => '4.9/5',

			/* ---- Appearance ---- */
			'accent'          => '#6C63F1',
			'type_scale'      => 'default',
			'sec_spacing'     => 'default',
			'radius_card'     => 24,
			'radius_input'    => 14,
			'shadow'          => 'default',
			'map_height'      => 360,
		);

		return $d;
	}
}

if ( ! function_exists( 'digistore_contact_default' ) ) {
	function digistore_contact_default( $key ) {
		$d = digistore_contact_defaults();
		return isset( $d[ $key ] ) ? $d[ $key ] : '';
	}
}

if ( ! function_exists( 'digistore_contact_get' ) ) {
	/**
	 * Read a Contact page theme mod with its default + type casting.
	 */
	function digistore_contact_get( $key ) {
		$default = digistore_contact_default( $key );
		$value   = get_theme_mod( 'digistore_contact_' . $key, $default );

		if ( is_bool( $default ) ) {
			return digistore_sanitize_checkbox( $value );
		}
		if ( is_int( $default ) ) {
			return (int) $value;
		}
		return $value;
	}
}

/* ------------------------------------------------------------------ */
/* Page detection + URLs                                               */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_is_page' ) ) {
	/**
	 * True on the Contact Page template (or a page with the "contact" slug).
	 */
	function digistore_contact_is_page() {
		if ( is_admin() || wp_doing_ajax() ) {
			return false;
		}
		if ( is_page_template( 'page-contact.php' ) ) {
			return true;
		}
		return ( function_exists( 'is_page' ) && is_page( 'contact' ) );
	}
}

if ( ! function_exists( 'digistore_contact_page_id' ) ) {
	function digistore_contact_page_id() {
		static $id = null;
		if ( null !== $id ) {
			return $id;
		}
		$id     = 0;
		$pages  = get_pages(
			array(
				'meta_key'   => '_wp_page_template',
				'meta_value' => 'page-contact.php',
			)
		);
		if ( ! empty( $pages ) ) {
			$id = (int) $pages[0]->ID;
		} else {
			$contact = get_page_by_path( 'contact' );
			if ( $contact ) {
				$id = (int) $contact->ID;
			}
		}
		return $id;
	}
}

if ( ! function_exists( 'digistore_contact_url' ) ) {
	/**
	 * Build a deep link into the Contact page, e.g. product/order/subject context.
	 *
	 * @param array $args Query args: product, order, subject.
	 */
	function digistore_contact_url( $args = array() ) {
		$page_id = digistore_contact_page_id();
		$url     = $page_id ? get_permalink( $page_id ) : home_url( '/#contact' );

		if ( $page_id && ! empty( $args ) ) {
			$clean = array();
			foreach ( $args as $key => $value ) {
				if ( null === $value || '' === (string) $value ) {
					continue;
				}
				$clean[ sanitize_key( $key ) ] = is_int( $value ) ? $value : sanitize_text_field( (string) $value );
			}
			if ( $clean ) {
				$url = add_query_arg( $clean, $url );
			}
		}
		return $url;
	}
}

/* ------------------------------------------------------------------ */
/* Dynamic collections                                                 */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_subject_ids' ) ) {
	/**
	 * Stable subject-category slugs used for routing + JS.
	 */
	function digistore_contact_subject_ids() {
		return array( 'general', 'pre_sale', 'support', 'custom', 'research', 'translation', 'partnership', 'bug', 'order' );
	}
}

if ( ! function_exists( 'digistore_contact_subjects' ) ) {
	/**
	 * Enabled subject categories: id => array( label, icon, email ).
	 */
	function digistore_contact_subjects() {
		$ids = digistore_contact_subject_ids();
		$out = array();
		foreach ( $ids as $i => $id ) {
			$n = $i + 1;
			if ( ! digistore_contact_get( 'subj' . $n . '_show' ) ) {
				continue;
			}
			$out[ $id ] = array(
				'label' => sanitize_text_field( digistore_contact_get( 'subj' . $n . '_label' ) ),
				'icon'  => digistore_sanitize_icon( digistore_contact_get( 'subj' . $n . '_icon' ) ),
				'email' => sanitize_email( digistore_contact_get( 'subj' . $n . '_email' ) ),
			);
		}
		return apply_filters( 'digistore_contact_subjects', $out );
	}
}

if ( ! function_exists( 'digistore_contact_ticket_subjects' ) ) {
	/**
	 * Subject slugs which are routed into the ticket workflow.
	 *
	 * @return array
	 */
	function digistore_contact_ticket_subjects() {
		$valid  = digistore_contact_subject_ids();
		$values = array_filter( array_map( 'sanitize_key', explode( ',', (string) digistore_contact_get( 'ticket_subjects' ) ) ) );
		$values = array_values( array_intersect( array_unique( $values ), $valid ) );
		return $values ? $values : array( 'support', 'order', 'bug' );
	}
}

if ( ! function_exists( 'digistore_contact_subject_is_ticket' ) ) {
	function digistore_contact_subject_is_ticket( $subject ) {
		if ( ! digistore_contact_get( 'store_ticket' ) ) {
			return false;
		}
		if ( function_exists( 'dsp_is_enabled' ) && ! dsp_is_enabled() ) {
			return false;
		}
		return in_array( sanitize_key( $subject ), digistore_contact_ticket_subjects(), true );
	}
}

if ( ! function_exists( 'digistore_contact_channels' ) ) {
	/**
	 * Contact channel cards (hero): array of enabled cards.
	 */
	function digistore_contact_channels() {
		$out = array();
		for ( $n = 1; $n <= 4; $n++ ) {
			if ( ! digistore_contact_get( 'ch' . $n . '_show' ) ) {
				continue;
			}
			$out[] = array(
				'icon'  => digistore_sanitize_icon( digistore_contact_get( 'ch' . $n . '_icon' ) ),
				'tone'  => digistore_contact_get( 'ch' . $n . '_tone' ),
				'title' => sanitize_text_field( digistore_contact_get( 'ch' . $n . '_title' ) ),
				'desc'  => sanitize_textarea_field( digistore_contact_get( 'ch' . $n . '_desc' ) ),
				'link'  => sanitize_text_field( digistore_contact_get( 'ch' . $n . '_link' ) ),
				'url'   => digistore_contact_get( 'ch' . $n . '_url' ),
				'avail' => sanitize_text_field( digistore_contact_get( 'ch' . $n . '_avail' ) ),
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'digistore_contact_offices' ) ) {
	function digistore_contact_offices() {
		$out = array();
		for ( $n = 1; $n <= 3; $n++ ) {
			if ( ! digistore_contact_get( 'office' . $n . '_show' ) ) {
				continue;
			}
			$out[] = array(
				'name'  => sanitize_text_field( digistore_contact_get( 'office' . $n . '_name' ) ),
				'addr'  => sanitize_textarea_field( digistore_contact_get( 'office' . $n . '_addr' ) ),
				'icon'  => digistore_sanitize_icon( digistore_contact_get( 'office' . $n . '_icon' ) ),
				'tone'  => digistore_contact_get( 'office' . $n . '_tone' ),
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'digistore_contact_hours' ) ) {
	function digistore_contact_hours() {
		$out = array();
		for ( $n = 1; $n <= 4; $n++ ) {
			$label = sanitize_text_field( digistore_contact_get( 'hours' . $n . '_label' ) );
			$value = sanitize_text_field( digistore_contact_get( 'hours' . $n . '_value' ) );
			if ( '' === $label && '' === $value ) {
				continue;
			}
			$out[] = array(
				'label' => $label,
				'value' => $value,
				'live'  => digistore_contact_get( 'hours' . $n . '_live' ),
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'digistore_contact_socials' ) ) {
	function digistore_contact_socials() {
		$map = array(
			'x'  => array( 'X', 'fa-brands fa-x-twitter' ),
			'fb' => array( 'Facebook', 'fa-brands fa-facebook-f' ),
			'li' => array( 'LinkedIn', 'fa-brands fa-linkedin-in' ),
			'ig' => array( 'Instagram', 'fa-brands fa-instagram' ),
			'yt' => array( 'YouTube', 'fa-brands fa-youtube' ),
			'gh' => array( 'GitHub', 'fa-brands fa-github' ),
		);
		$out = array();
		foreach ( $map as $key => $data ) {
			$url = trim( (string) digistore_contact_get( 'social_' . $key ) );
			if ( '' === $url || '#' === $url ) {
				continue;
			}
			$out[] = array(
				'label' => $data[0],
				'icon'  => $data[1],
				'url'   => $url,
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'digistore_contact_faq' ) ) {
	function digistore_contact_faq() {
		$out = array();
		for ( $n = 1; $n <= 8; $n++ ) {
			$q = sanitize_text_field( digistore_contact_get( 'faq' . $n . '_q' ) );
			$a = digistore_contact_get( 'faq' . $n . '_a' );
			if ( '' === $q && '' === trim( (string) $a ) ) {
				continue;
			}
			$out[] = array(
				'q' => $q,
				'a' => wp_kses_post( $a ),
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'digistore_contact_section_order' ) ) {
	function digistore_contact_section_order() {
		$order = digistore_sanitize_contact_order( digistore_contact_get( 'order' ) );
		return array_values( array_filter( explode( ',', $order ) ) );
	}
}

if ( ! function_exists( 'digistore_contact_tone_style' ) ) {
	/**
	 * Icon-chip tone: returns an inline style string.
	 */
	function digistore_contact_tone_style( $tone ) {
		$map = array(
			'brand'  => 'background:var(--brand-50);color:var(--brand-600)',
			'mint'   => 'background:var(--mint-50);color:var(--mint-500)',
			'pink'   => 'background:var(--pink-50);color:var(--pink-500)',
			'amber'  => 'background:var(--amber-50);color:var(--amber-500)',
			'sky'    => 'background:var(--sky-50);color:var(--sky-500)',
			'dark'   => 'background:var(--surface-3);color:var(--text)',
		);
		$tone = (string) $tone;
		return isset( $map[ $tone ] ) ? $map[ $tone ] : $map['brand'];
	}
}

if ( ! function_exists( 'digistore_contact_icon' ) ) {
	/**
	 * Echo an icon: Font Awesome class or emoji/text.
	 */
	function digistore_contact_icon( $icon, $fallback = 'fa-solid fa-circle' ) {
		$icon = trim( (string) $icon );
		if ( '' === $icon ) {
			$icon = $fallback;
		}
		if ( false !== strpos( $icon, 'fa-' ) ) {
			echo '<i class="' . esc_attr( $icon ) . '" aria-hidden="true"></i>';
		} else {
			echo '<span class="c-emoji" aria-hidden="true">' . esc_html( $icon ) . '</span>';
		}
	}
}

/* ------------------------------------------------------------------ */
/* WooCommerce customer context (prefill, orders, products)            */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_prefill' ) ) {
	/**
	 * Determine whether an address is suitable for automatic contact prefill.
	 *
	 * Internal development domains must never become the default contact email.
	 *
	 * @param string $email Email candidate.
	 * @return bool
	 */
	function digistore_contact_is_public_email( $email ) {
		$email = sanitize_email( (string) $email );
		if ( ! is_email( $email ) ) {
			return false;
		}
		$parts = explode( '@', $email );
		$domain = strtolower( isset( $parts[1] ) ? $parts[1] : '' );
		if ( '' === $domain ) {
			return false;
		}
		foreach ( array( '.local', '.localhost', '.test', '.invalid' ) as $reserved_suffix ) {
			if ( substr( $domain, -strlen( $reserved_suffix ) ) === $reserved_suffix ) {
				return false;
			}
		}
		return 'localhost' !== $domain;
	}

	/**
	 * Everything the form needs to pre-fill itself for the current visitor:
	 * account details, recent orders, purchased products + URL context.
	 */
	function digistore_contact_prefill() {
		$ctx = array(
			'first'      => '',
			'last'       => '',
			'email'      => '',
			'phone'      => '',
			'orders'     => array(),
			'products'   => array(),
			'order_id'   => 0,
			'order_ref'  => '',
			'product_id' => 0,
			'subject'    => '',
			'message'    => '',
			'user'       => null,
		);

		/* Logged-in customer details (WP + WooCommerce billing). */
		if ( is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$ctx['user']  = $user;
			$ctx['first'] = (string) $user->first_name;
			$ctx['last']  = (string) $user->last_name;

			$billing_first = (string) get_user_meta( $user->ID, 'billing_first_name', true );
			$billing_last  = (string) get_user_meta( $user->ID, 'billing_last_name', true );
			$billing_email = (string) get_user_meta( $user->ID, 'billing_email', true );
			$billing_phone = (string) get_user_meta( $user->ID, 'billing_phone', true );

			if ( function_exists( 'WC' ) && WC()->customer ) {
				$wc_billing_email = sanitize_email( (string) WC()->customer->get_billing_email() );
				if ( '' !== $wc_billing_email ) {
					$billing_email = $wc_billing_email;
				}
			}

			if ( '' === $ctx['first'] && '' !== $billing_first ) {
				$ctx['first'] = $billing_first;
			}
			if ( '' === $ctx['last'] && '' !== $billing_last ) {
				$ctx['last'] = $billing_last;
			}
			$prefill_enabled = (bool) apply_filters( 'digistore_contact_email_prefill_enabled', true );
			if ( $prefill_enabled ) {
				if ( digistore_contact_is_public_email( $billing_email ) ) {
					$ctx['email'] = sanitize_email( $billing_email );
				} elseif ( digistore_contact_is_public_email( $user->user_email ) ) {
					$ctx['email'] = sanitize_email( $user->user_email );
				}
			}
			$ctx['phone'] = $billing_phone;

			/* Recent orders + purchased products. */
			if ( function_exists( 'wc_get_orders' ) ) {
				$orders = wc_get_orders(
					array(
						'customer'    => (int) $user->ID,
						'limit'       => 10,
						'orderby'     => 'date',
						'order'       => 'DESC',
						'return'      => 'objects',
					)
				);
				foreach ( $orders as $order ) {
					if ( ! $order ) {
						continue;
					}
					$total = html_entity_decode( wp_strip_all_tags( (string) $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' );
					$ctx['orders'][] = array(
						'id'    => (int) $order->get_id(),
						'label' => sprintf(
							/* translators: 1: order number, 2: date, 3: item count, 4: total. */
							__( '#%1$s — %2$s · %3$s items · %4$s', 'digistore' ),
							$order->get_order_number(),
							date_i18n( get_option( 'date_format' ), $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() ),
							number_format_i18n( $order->get_item_count() ),
							$total
						),
					);
					if ( '' === $ctx['order_ref'] ) {
						$ctx['order_id']   = (int) $order->get_id();
						$ctx['order_ref']  = '#' . $order->get_order_number();
					}
				}
			}
		}

		/* URL context: product page / checkout / account deep links. */
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['product'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$pid = absint( $_GET['product'] );
			if ( $pid && 'product' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
				$ctx['product_id'] = $pid;
				if ( ! isset( $ctx['products'][ $pid ] ) ) {
					$ctx['products'][ $pid ] = get_the_title( $pid );
				}
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['order'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$oid = absint( $_GET['order'] );
			if ( $oid ) {
				$owns = false;
				if ( function_exists( 'wc_get_order' ) ) {
					$order = wc_get_order( $oid );
					if ( $order && is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
						$owns   = true;
						$exists = false;
						foreach ( $ctx['orders'] as $o ) {
							if ( (int) $o['id'] === $oid ) {
								$exists = true;
								break;
							}
						}
						if ( ! $exists ) {
							$total  = wp_strip_all_tags( (string) $order->get_formatted_order_total() );
							$ctx['orders'][] = array(
								'id'    => $oid,
								'label' => sprintf(
									/* translators: 1: order number, 2: date, 3: item count, 4: total. */
									__( '#%1$s — %2$s · %3$s items · %4$s', 'digistore' ),
									$order->get_order_number(),
									date_i18n( get_option( 'date_format' ), $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() ),
									number_format_i18n( $order->get_item_count() ),
									$total
								),
							);
						}
					}
				}
				if ( $owns || ! is_user_logged_in() ) {
					if ( ! is_user_logged_in() ) {
						$ctx['order_id']  = 0; // Guests cannot select an order — they can type the reference.
						$ctx['order_ref'] = '#' . $oid;
					}
				}
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['subject'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$subject = sanitize_key( wp_unslash( $_GET['subject'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( digistore_contact_subjects()[ $subject ] ) ) {
				$ctx['subject'] = $subject;
			}
		}

		/* Keep the purchased-product list (it was trimmed by the order loop above). */
		if ( is_user_logged_in() && function_exists( 'wc_get_orders' ) && $ctx['orders'] ) {
			foreach ( $ctx['orders'] as $o ) {
				$order = wc_get_order( (int) $o['id'] );
				if ( ! $order ) {
					continue;
				}
				foreach ( $order->get_items() as $item ) {
					$pid = $item ? (int) $item->get_product_id() : 0;
					if ( $pid && ! isset( $ctx['products'][ $pid ] ) ) {
						$ctx['products'][ $pid ] = get_the_title( $pid );
					}
				}
			}
		}

		/* Sort product titles by name for a tidy <select>. */
		if ( $ctx['products'] ) {
			asort( $ctx['products'], SORT_FLAG_CASE | SORT_NATURAL );
		}

		return $ctx;
	}
}

/* ------------------------------------------------------------------ */
/* Math captcha (server-issued, server-verified)                       */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_captcha_issue' ) ) {
	/**
	 * Issue a new math question. The answer lives in a transient, never in HTML.
	 */
	function digistore_contact_captcha_issue() {
		$a     = wp_rand( 1, 9 );
		$b     = wp_rand( 1, 9 );
		$token = wp_generate_password( 12, false, false );
		set_transient( 'digistore_cap_' . $token, $a + $b, 30 * MINUTE_IN_SECONDS );
		return array(
			'a'     => $a,
			'b'     => $b,
			'token' => $token,
		);
	}
}

if ( ! function_exists( 'digistore_contact_captcha_verify' ) ) {
	function digistore_contact_captcha_verify( $token, $answer ) {
		$token = (string) $token;
		if ( ! preg_match( '/^[A-Za-z0-9]{6,32}$/', $token ) ) {
			return false;
		}
		$key = 'digistore_cap_' . $token;
		$sum = get_transient( $key );
		if ( false === $sum ) {
			return false;
		}
		delete_transient( $key );
		return (int) $sum === (int) $answer;
	}
}

/* ------------------------------------------------------------------ */
/* WhatsApp deep link with contact tokens                              */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_wa_url' ) ) {
	/**
	 * wa.me link pre-filled from the contact WhatsApp template.
	 *
	 * Tokens: {{subject}} {{order}} {{product_name}} {{page_url}}
	 */
	function digistore_contact_wa_url( $subject_id = '', $order_label = '', $product_name = '' ) {
		if ( ! digistore_contact_get( 'wa_show' ) ) {
			return '';
		}
		$phone = function_exists( 'digistore_wa_phone_digits' ) ? digistore_wa_phone_digits() : '';
		if ( '' === $phone ) {
			return '';
		}
		$subjects = digistore_contact_subjects();
		$label    = ( $subject_id && isset( $subjects[ $subject_id ] ) ) ? $subjects[ $subject_id ]['label'] : '';

		$map = array(
			'{{subject}}'     => $label,
			'{{order}}'       => (string) $order_label,
			'{{product_name}}' => (string) $product_name,
			'{{page_url}}'    => home_url( add_query_arg( null, null ) ),
		);
		$tpl = (string) digistore_contact_get( 'wa_msg' );
		return 'https://wa.me/' . $phone . '?text=' . rawurlencode( strtr( $tpl, $map ) );
	}
}

/* ------------------------------------------------------------------ */
/* Success state + email                                               */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_success_html' ) ) {
	/**
	 * Server-rendered success card (all dynamic parts escaped).
	 */
	function digistore_contact_success_html( $ref, $first, $subject_label, $email, $ticket_url = '', $is_ticket = true ) {
		$reply_time   = sanitize_text_field( digistore_contact_get( 'reply_time' ) );
		$title        = sanitize_text_field( digistore_contact_get( 'success_title' ) );
		$tpl          = (string) digistore_contact_get( 'success_msg' );
		$ref_label    = $is_ticket ? sanitize_text_field( digistore_contact_get( 'success_ref' ) ) : __( 'Reference', 'digistore' );
		$btn_home     = sanitize_text_field( digistore_contact_get( 'btn_home' ) );
		$btn_again    = sanitize_text_field( digistore_contact_get( 'btn_again' ) );

		$message = strtr(
			$tpl,
			array(
				'{name}'       => $first,
				'{email}'      => $email,
				'{subject}'    => $subject_label,
				'{ref}'        => $ref,
				'{reply_time}' => $reply_time,
			)
		);

		ob_start();
		?>
		<div class="success-state">
			<div class="check"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $message ); ?></p>
			<div class="ref">
				<?php echo esc_html( $ref_label ); ?>: <code id="refCode"><?php echo esc_html( $ref ); ?></code>
				<button type="button" class="btn btn--xs btn--ghost" id="copyRef" aria-label="<?php echo esc_attr( $is_ticket ? __( 'Copy ticket ID', 'digistore' ) : __( 'Copy reference', 'digistore' ) ); ?>"><i class="fa-solid fa-copy" aria-hidden="true"></i></button>
			</div>
			<div class="success-actions">
				<?php if ( $ticket_url ) : ?><a href="<?php echo esc_url( $ticket_url ); ?>" class="btn btn--brand"><i class="fa-solid fa-life-ring" aria-hidden="true"></i> <?php esc_html_e( 'View ticket', 'digistore' ); ?></a><?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn <?php echo $ticket_url ? 'btn--ghost' : 'btn--brand'; ?>"><i class="fa-solid fa-house" aria-hidden="true"></i> <?php echo esc_html( $btn_home ); ?></a>
				<button type="button" class="btn btn--ghost" id="sendAnother"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <?php echo esc_html( $btn_again ); ?></button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'digistore_contact_mail_body' ) ) {
	/**
	 * Styled HTML email body (all user input escaped).
	 */
	function digistore_contact_mail_body( $data, $ref ) {
		$rows = array(
			( ! empty( $data['is_ticket'] ) ? __( 'Ticket ID', 'digistore' ) : __( 'Reference', 'digistore' ) ) => $ref,
			__( 'Subject category', 'digistore' ) => $data['subject_label'],
			__( 'Name', 'digistore' )        => trim( $data['first_name'] . ' ' . $data['last_name'] ),
			__( 'Email', 'digistore' )       => $data['email'],
			__( 'Phone', 'digistore' )       => $data['phone'],
			__( 'Order reference', 'digistore' ) => $data['order_ref'],
			__( 'Selected order', 'digistore' )  => $data['order_label'],
			__( 'Product', 'digistore' )      => $data['product_label'],
			__( 'Customer', 'digistore' )     => $data['customer'],
			__( 'Submitted', 'digistore' )    => current_time( 'mysql' ),
			__( 'Page', 'digistore' )         => $data['page_url'],
		);

		$html  = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#0F1222;line-height:1.6">';
		$html .= '<h2 style="margin:0 0 4px;font-size:19px">' . esc_html( get_bloginfo( 'name' ) ) . ' — ' . esc_html__( 'New contact message', 'digistore' ) . '</h2>';
		$html .= '<hr style="border:0;border-top:1px solid #E9EBF3;margin:12px 0">';

		foreach ( $rows as $label => $value ) {
			if ( '' === trim( (string) $value ) ) {
				continue;
			}
			$html .= '<p style="margin:6px 0"><strong style="color:#4D5473">' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
		}

		$html .= '<hr style="border:0;border-top:1px solid #E9EBF3;margin:12px 0">';
		$html .= '<p style="margin:6px 0"><strong style="color:#4D5473">' . esc_html__( 'Message', 'digistore' ) . ':</strong><br>' . nl2br( esc_html( $data['message'] ) ) . '</p>';
		$html .= '</div>';

		return apply_filters( 'digistore_contact_mail_body', $html, $data, $ref );
	}
}

/* ------------------------------------------------------------------ */
/* AJAX: submit                                                        */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_rate_key' ) ) {
	function digistore_contact_rate_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		return 'digistore_crl_' . md5( $ip );
	}
}

if ( ! function_exists( 'digistore_ajax_contact_submit' ) ) {
	/**
	 * Contact form submission: nonce + anti-spam + validation + email + storage.
	 */
	function digistore_ajax_contact_submit() {
		check_ajax_referer( 'digistore_contact', 'nonce' );

		if ( ! digistore_contact_get( 'form_enable' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'The contact form is currently disabled. Please email us directly.', 'digistore' ),
					'code'    => 'disabled',
				)
			);
		}

		$subjects = digistore_contact_subjects();
		$err_fix  = (string) digistore_contact_get( 'err_fix' );

		/* --- Field collection (sanitized). --- */
		$post_scalar = function( $key ) {
			return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? (string) wp_unslash( $_POST[ $key ] ) : '';
		};
		$first    = sanitize_text_field( $post_scalar( 'first_name' ) );
		$last     = sanitize_text_field( $post_scalar( 'last_name' ) );
		$email    = sanitize_email( $post_scalar( 'email' ) );
		$phone    = sanitize_text_field( $post_scalar( 'phone' ) );
		$subject  = sanitize_key( $post_scalar( 'subject' ) );
		$message  = sanitize_textarea_field( $post_scalar( 'message' ) );
		$privacy  = isset( $_POST['privacy'] ) && is_scalar( $_POST['privacy'] ) && '1' === (string) $_POST['privacy'];
		$order_id = absint( $post_scalar( 'order_id' ) );
		$order_ref = sanitize_text_field( $post_scalar( 'order_ref' ) );
		$product_id = absint( $post_scalar( 'product_id' ) );

		/* --- (1) Honeypot: silently accept, never deliver. --- */
		$honeypot = sanitize_text_field( $post_scalar( 'website' ) );
		if ( digistore_contact_get( 'honeypot_enable' ) && '' !== $honeypot ) {
			$ref_fake = 'TKT-' . strtoupper( substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 6 ) );
			wp_send_json_success(
				array(
					'html' => digistore_contact_success_html( $ref_fake, $first ? $first : __( 'there', 'digistore' ), isset( $subjects[ $subject ] ) ? $subjects[ $subject ]['label'] : '', $email ),
					'ref'  => $ref_fake,
					'fake' => true,
				)
			);
		}

		/* --- (2) Rate limiter (read check first; increment only on valid submission). --- */
		$rate_max    = max( 1, (int) digistore_contact_get( 'rate_max' ) );
		$rate_window = max( 1, (int) digistore_contact_get( 'rate_window' ) );
		$rate_key    = digistore_contact_rate_key();
		$rate_count  = (int) get_transient( $rate_key );
		if ( $rate_count >= $rate_max ) {
			wp_send_json_error(
				array(
					'message' => (string) digistore_contact_get( 'err_rate' ),
					'code'    => 'rate',
				)
			);
		}

		/* --- (3) Time check: prefer server-signed timestamp to avoid client clock skew. --- */
		$min_sec = max( 0, (int) digistore_contact_get( 'min_seconds' ) );
		$srv_ts  = isset( $_POST['_ts_srv'] ) && is_scalar( $_POST['_ts_srv'] ) ? (int) $_POST['_ts_srv'] : 0;
		$srv_sig = isset( $_POST['_ts_sig'] ) && is_scalar( $_POST['_ts_sig'] ) ? sanitize_text_field( wp_unslash( $_POST['_ts_sig'] ) ) : '';
		if ( $srv_ts > 0 && '' !== $srv_sig && hash_equals( hash_hmac( 'sha256', (string) $srv_ts, wp_salt( 'nonce' ) ), $srv_sig ) ) {
			$elapsed_sec = time() - $srv_ts;
			if ( $elapsed_sec > 4 * HOUR_IN_SECONDS || ( $min_sec > 0 && $elapsed_sec < $min_sec ) ) {
				wp_send_json_error(
					array(
						'message' => (string) digistore_contact_get( 'err_slow' ),
						'code'    => 'slow',
					)
				);
			}
		} else {
			$ts      = isset( $_POST['_ts'] ) && is_scalar( $_POST['_ts'] ) ? (int) $_POST['_ts'] : 0;
			$now_ms  = (int) ( microtime( true ) * 1000 );
			$elapsed = $now_ms - $ts;
			$min_ms  = $min_sec * 1000;
			// Allow generous tolerance for browser/server clock skew on legacy fallback.
			if ( $ts <= 0 || $elapsed > 4 * HOUR_IN_SECONDS * 1000 || ( $min_ms > 0 && $elapsed >= 0 && $elapsed < $min_ms ) ) {
				wp_send_json_error(
					array(
						'message' => (string) digistore_contact_get( 'err_slow' ),
						'code'    => 'slow',
					)
				);
			}
		}

		/* --- (4) Math captcha (server-verified, single use). --- */
		$err_captcha = (string) digistore_contact_get( 'err_captcha' );
		if ( digistore_contact_get( 'captcha_enable' ) ) {
			$token = isset( $_POST['captcha_token'] ) && is_scalar( $_POST['captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['captcha_token'] ) ) : '';
			$ans   = isset( $_POST['captcha'] ) && is_scalar( $_POST['captcha'] ) ? sanitize_text_field( wp_unslash( $_POST['captcha'] ) ) : '';
			if ( '' === $ans || ! digistore_contact_captcha_verify( $token, $ans ) ) {
				wp_send_json_error(
					array(
						'message' => $err_captcha,
						'errors'  => array( 'captcha' => $err_captcha ),
						'code'    => 'captcha',
					)
				);
			}
		}

		/* --- (5) Field validation. --- */
		$errors = array();
		$min_msg = max( 1, (int) digistore_contact_get( 'msg_min' ) );
		$max_msg = max( $min_msg, (int) digistore_contact_get( 'msg_max' ) );

		if ( '' === $first ) {
			$errors['first_name'] = (string) digistore_contact_get( 'err_first' );
		}
		if ( '' === $last ) {
			$errors['last_name'] = (string) digistore_contact_get( 'err_last' );
		}
		if ( '' === $email || ! is_email( $email ) ) {
			$errors['email'] = (string) digistore_contact_get( 'err_email' );
		}
		if ( ! isset( $subjects[ $subject ] ) ) {
			$enabled          = array_keys( $subjects );
			$errors['subject'] = (string) digistore_contact_get( 'err_subject' );
			$subject          = $enabled ? $enabled[0] : 'general';
		}
		$message_length = function_exists( 'mb_strlen' ) ? mb_strlen( $message ) : strlen( $message );
		if ( $message_length < $min_msg ) {
			$errors['message'] = str_replace( '{min}', (string) $min_msg, (string) digistore_contact_get( 'err_msg' ) );
		}
		if ( $message_length > $max_msg ) {
			$message = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, $max_msg ) : substr( $message, 0, $max_msg );
		}
		if ( ! $privacy ) {
			$errors['privacy'] = (string) digistore_contact_get( 'err_privacy' );
		}
		if ( $errors ) {
			wp_send_json_error(
				array(
					'message' => $err_fix,
					'errors'  => $errors,
					'code'    => 'validation',
				)
			);
		}
		// Increment rate limit only after anti-spam and validation pass.
		set_transient( $rate_key, $rate_count + 1, $rate_window * MINUTE_IN_SECONDS );

		/* --- (6) WooCommerce context: verify ownership, resolve labels. --- */
		$order_label   = '';
		$product_label = '';
		$customer      = __( 'Guest', 'digistore' );

		if ( $order_id ) {
			if ( function_exists( 'wc_get_order' ) ) {
				$order = wc_get_order( $order_id );
				if ( $order && is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
					$order_label = '#' . $order->get_order_number();
					if ( '' === $order_ref ) {
						$order_ref = $order_label;
					}
				} else {
					$order_id = 0; // Silently drop orders that do not belong to the visitor.
				}
			} else {
				$order_id = 0;
			}
		}
		if ( $product_id ) {
			$post = get_post( $product_id );
			if ( $post && 'product' === $post->post_type && 'publish' === $post->post_status ) {
				$product_label = get_the_title( $post );
			} else {
				$product_id = 0;
			}
		}
		if ( is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$customer = sprintf(
				/* translators: 1: display name, 2: user email. */
				__( '%1$s (%2$s)', 'digistore' ),
				$user->display_name,
				$user->user_email
			);
		}

		$subject_label = isset( $subjects[ $subject ] ) ? $subjects[ $subject ]['label'] : $subject;
		$routes_as_ticket = digistore_contact_subject_is_ticket( $subject );
		$ref           = ( $routes_as_ticket ? 'TKT-' : 'MSG-' ) . strtoupper( substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 6 ) );

		/* Where the visitor actually submitted from (not admin-ajax.php). */
		$page_url = esc_url_raw( $post_scalar( 'page_url' ) );
		if ( ! $page_url ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page_url = home_url( add_query_arg( null, null ) );
		}

		$data = array(
			'first_name'    => $first,
			'last_name'     => $last,
			'email'         => $email,
			'phone'         => $phone,
			'subject'       => $subject,
			'subject_label' => $subject_label,
			'message'       => $message,
			'order_id'      => $order_id,
			'order_ref'     => $order_ref,
			'order_label'   => $order_label,
			'product_id'    => $product_id,
			'product_label' => $product_label,
			'customer'      => $customer,
			'page_url'      => $page_url,
		);

		/* Every valid inquiry is stored before optional routing or email delivery.
		   A database failure is therefore an actual submission failure. */
		if ( function_exists( 'digistore_contact_store' ) ) {
			$stored = digistore_contact_store( $data );
			if ( is_wp_error( $stored ) ) {
				wp_send_json_error(
					array(
						'message' => $stored->get_error_message(),
						'code'    => 'storage',
					),
					500
				);
			}
			$record_id = isset( $stored['id'] ) ? absint( $stored['id'] ) : 0;
			$stored_ref = isset( $stored['reference'] ) ? sanitize_text_field( $stored['reference'] ) : '';
			if ( $record_id && $stored_ref ) {
				$ref = $stored_ref;
			}
			if ( ! empty( $stored['_existing'] ) ) {
				wp_send_json_success(
					array(
						'html' => digistore_contact_success_html( $ref, $first, $subject_label, $email ),
						'ref'  => $ref,
						'ticket_url' => '',
					)
				);
			}
		} else {
			wp_send_json_error(
				array(
					'message' => __( 'The contact inbox is unavailable. Please try again later.', 'digistore' ),
					'code'    => 'storage',
				),
				500
			);
		}

		/* --- (7) Route support-related inquiries into the support desk. --- */
		$ticket_id = 0;
		$is_ticket = digistore_contact_get( 'store_ticket' ) && digistore_contact_subject_is_ticket( $subject );
		if ( $is_ticket && function_exists( 'dsp_create_ticket' ) ) {
			$ticket_result = dsp_create_ticket( array(
				'subject'     => sprintf( '%s — %s', $subject_label, trim( $first . ' ' . $last ) ),
				'category'    => $subject,
				'priority'    => 'normal',
				'message'     => $message,
				'order_id'    => $order_id,
				'product_id'  => $product_id,
				'user_id'     => get_current_user_id(),
				'guest_name'  => trim( $first . ' ' . $last ),
				'guest_email' => $email,
				'source'      => 'contact',
				'notify'      => false,
			) );
			if ( is_wp_error( $ticket_result ) ) {
				// A storage/database failure must not discard a valid contact
				// inquiry; deliver it through the configured mailbox instead.
				do_action( 'digistore_contact_ticket_create_failed', $ticket_result, $data, $ref );
				$is_ticket = false;
				$ticket_id = 0;
				$ref       = 'MSG-' . strtoupper( substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 6 ) );
			} else {
				$ticket_id = absint( $ticket_result );
				if ( $ticket_id && function_exists( 'dsp_get_ticket' ) ) {
					$created = dsp_get_ticket( $ticket_id );
					if ( $created && ! empty( $created['number'] ) ) {
						$ref = sanitize_text_field( $created['number'] );
					}
				}
			}
		} elseif ( $is_ticket ) {
			// Support module unavailable — deliver as a plain message instead.
			$is_ticket = false;
			$ref       = 'MSG-' . strtoupper( substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 6 ) );
		}
		if ( $is_ticket && ! $ticket_id ) {
			$is_ticket = false;
			$ref       = 'MSG-' . strtoupper( substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 6 ) );
		}

		if ( $record_id ) {
			digistore_contact_update_record(
				$record_id,
				array(
					'reference' => $ref,
					'ticket_id' => $ticket_id,
				)
			);
		}

		$data['is_ticket'] = (bool) $is_ticket;
		$data['reference'] = $ref;

		/* --- (8) Deliver email to the routed inbox (reply-to = customer). --- */
		$to = isset( $subjects[ $subject ]['email'] ) ? $subjects[ $subject ]['email'] : '';
		if ( ! is_email( $to ) ) {
			$to = sanitize_email( digistore_contact_get( 'mail_to' ) );
		}
		if ( ! is_email( $to ) ) {
			$to = (string) get_option( 'admin_email' );
		}

		$prefix      = trim( (string) digistore_contact_get( 'mail_prefix' ) );
		$mail_subject = trim( $prefix . ' [' . $ref . '] ' . $subject_label . ' — ' . $first . ' ' . $last );
		$mail_subject = str_replace( array( "\r", "\n" ), ' ', $mail_subject );

		$reply_name = trim( str_replace( array( "\r", "\n", '"', '<', '>' ), '', sanitize_text_field( $first . ' ' . $last ) ) );
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'' !== $reply_name
				? sprintf( 'Reply-To: "%s" <%s>', $reply_name, $email )
				: sprintf( 'Reply-To: %s', $email ),
		);
		$headers = apply_filters( 'digistore_contact_mail_headers', $headers, $data, $ref );

		$sent = wp_mail( $to, $mail_subject, digistore_contact_mail_body( $data, $ref ), $headers );
		/**
		 * Filter the delivery result — allow a plugin to force success when
		 * it handles delivery itself (CRM webhook, logging service, …).
		 */
		$sent = (bool) apply_filters( 'digistore_contact_mail_sent', $sent, $data, $ref );

		if ( ! $sent ) {
			if ( $record_id ) {
				digistore_contact_update_record( $record_id, array( 'mail_status' => 'failed' ) );
			}
			do_action( 'digistore_contact_mail_failed', $data, $ref, $ticket_id );
			$ticket_url = $ticket_id && function_exists( 'dsp_share_url' ) ? dsp_share_url( $ticket_id ) : '';
			wp_send_json_success(
				array(
					'html' => digistore_contact_success_html( $ref, $first, $subject_label, $email, $ticket_url, $is_ticket ),
					'ref'  => $ref,
					'ticket_url' => esc_url_raw( $ticket_url ),
					'mail_status' => 'failed',
					'message' => __( 'Your message was saved. Email delivery is temporarily unavailable.', 'digistore' ),
				)
			);
		}

		if ( $record_id ) {
			digistore_contact_update_record( $record_id, array( 'mail_status' => 'sent' ) );
		}

		$ticket_url = $ticket_id && function_exists( 'dsp_share_url' ) ? dsp_share_url( $ticket_id ) : '';
		do_action( 'digistore_contact_submitted', $data, $ref, $ticket_id );

		wp_send_json_success(
			array(
				'html' => digistore_contact_success_html( $ref, $first, $subject_label, $email, $ticket_url, $is_ticket ),
				'ref'  => $ref,
				'ticket_url' => esc_url_raw( $ticket_url ),
			)
		);
	}
}
add_action( 'wp_ajax_digistore_contact_submit', 'digistore_ajax_contact_submit' );
add_action( 'wp_ajax_nopriv_digistore_contact_submit', 'digistore_ajax_contact_submit' );

/* ------------------------------------------------------------------ */
/* AJAX: new captcha question (refresh button)                         */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_ajax_contact_captcha' ) ) {
	function digistore_ajax_contact_captcha() {
		check_ajax_referer( 'digistore_contact', 'nonce' );
		if ( ! digistore_contact_get( 'captcha_enable' ) ) {
			wp_send_json_error( array( 'message' => __( 'Captcha is disabled.', 'digistore' ) ) );
		}
		wp_send_json_success( digistore_contact_captcha_issue() );
	}
}
add_action( 'wp_ajax_digistore_contact_captcha', 'digistore_ajax_contact_captcha' );
add_action( 'wp_ajax_nopriv_digistore_contact_captcha', 'digistore_ajax_contact_captcha' );

/* ------------------------------------------------------------------ */
/* Script data (localized into contact.js)                             */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_script_data' ) ) {
	function digistore_contact_script_data() {
		$subjects = digistore_contact_subjects();
		$labels   = array();
		foreach ( $subjects as $id => $subject ) {
			$labels[ $id ] = $subject['label'];
		}

		$phone = function_exists( 'digistore_wa_phone_digits' ) ? digistore_wa_phone_digits() : '';
		$wa_on = digistore_contact_get( 'wa_show' ) && '' !== $phone;

		$min_msg = max( 1, (int) digistore_contact_get( 'msg_min' ) );

		return array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'url'         => admin_url( 'admin-ajax.php' ),
			'action'      => 'digistore_contact_submit',
			'actionCaptcha' => 'digistore_contact_captcha',
			'nonce'       => wp_create_nonce( 'digistore_contact' ),
			'enabled'     => (bool) digistore_contact_get( 'form_enable' ),
			'btnLabel'    => (string) digistore_contact_get( 'submit_text' ),
			'minSeconds'  => max( 0, (int) digistore_contact_get( 'min_seconds' ) ),
			'rateMax'     => max( 1, (int) digistore_contact_get( 'rate_max' ) ),
			'captcha'     => (bool) digistore_contact_get( 'captcha_enable' ),
			'msgMin'      => $min_msg,
			'msgMax'      => max( $min_msg, (int) digistore_contact_get( 'msg_max' ) ),
			'showCounter' => (bool) digistore_contact_get( 'show_counter' ),
			'subjects'    => $labels,
			'ticketSubjects' => ( digistore_contact_get( 'store_ticket' ) && function_exists( 'dsp_is_enabled' ) && dsp_is_enabled() ) ? array_values( digistore_contact_ticket_subjects() ) : array(),
			'pageUrl'     => home_url( add_query_arg( null, null ) ),
			'wa'          => array(
				'enabled'  => (bool) $wa_on,
				'base'     => $wa_on ? 'https://wa.me/' . $phone : '',
				'template' => (string) digistore_contact_get( 'wa_msg' ),
				'label'    => (string) digistore_contact_get( 'wa_label' ),
			),
			'i18n'        => array(
				'errFirst'   => (string) digistore_contact_get( 'err_first' ),
				'errLast'    => (string) digistore_contact_get( 'err_last' ),
				'errEmail'   => (string) digistore_contact_get( 'err_email' ),
				'errMsg'     => str_replace( '{min}', (string) $min_msg, (string) digistore_contact_get( 'err_msg' ) ),
				'errPrivacy' => (string) digistore_contact_get( 'err_privacy' ),
				'errCaptcha' => (string) digistore_contact_get( 'err_captcha' ),
				'errSubject' => (string) digistore_contact_get( 'err_subject' ),
				'errFix'     => (string) digistore_contact_get( 'err_fix' ),
				'errSlow'    => (string) digistore_contact_get( 'err_slow' ),
				'errRate'    => (string) digistore_contact_get( 'err_rate' ),
				'counter'    => (string) digistore_contact_get( 'counter_fmt' ),
				'copied'     => (string) digistore_contact_get( 'copied_msg' ),
				'newQ'       => __( 'New question generated', 'digistore' ),
				'sending'    => __( 'Sending…', 'digistore' ),
				'netError'   => __( 'Network error. Please check your connection and try again.', 'digistore' ),
				'toastSent'  => str_replace( '{reply_time}', (string) digistore_contact_get( 'reply_time' ), (string) digistore_contact_get( 'toast_sent' ) ),
			),
			'tokens'      => array(
				'counter'      => (string) digistore_contact_get( 'counter_fmt' ),
				'subjectLabel' => isset( $labels['general'] ) ? $labels['general'] : '',
			),
		);
	}
}

/* ------------------------------------------------------------------ */
/* Customizer: Contact Page sections                                   */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_customize_register' ) ) {
	if ( ! function_exists( 'digistore_contact_row_active' ) ) {
	/**
	 * Conditional controls: channel/subject rows appear only when that
	 * row's master "show" switch is on. Returns an active_callback.
	 */
	function digistore_contact_row_active( $group, $n ) {
		$master = 'digistore_contact_' . $group . $n . '_show';
		return static function( $control ) use ( $master ) {
			$current = $control->manager->get_setting( $master );
			$current = $current ? $current->value() : get_theme_mod( $master );
			return ! empty( $current );
		};
	}
}

	function digistore_contact_customize_register( $wp_customize ) {
		if ( ! $wp_customize->get_panel( 'p_support' ) ) {
			return;
		}

		/* Compact field adder bound to this registration pass. */
		$add = static function ( $key, $label, $section, $type = 'text', $extra = array(), $sanitize = '' ) use ( $wp_customize ) {
			$default = digistore_contact_default( $key );
			if ( '' === $sanitize ) {
				$map = array(
					'checkbox' => 'digistore_sanitize_checkbox',
					'number'   => 'absint',
					'textarea' => 'digistore_sanitize_textarea',
					'url'      => 'digistore_sanitize_url_allow_anchor',
					'email'    => 'sanitize_email',
					'select'   => 'sanitize_text_field',
				);
				$sanitize = isset( $map[ $type ] ) ? $map[ $type ] : 'sanitize_text_field';
			}
			digistore_add( $wp_customize, 'digistore_contact_' . $key, $section, $label, $type, $default, $sanitize, $extra );
		};

		$tones = array(
			'brand' => __( 'Brand / Violet', 'digistore' ),
			'mint'  => __( 'Mint / Green', 'digistore' ),
			'pink'  => __( 'Pink', 'digistore' ),
			'amber' => __( 'Amber / Orange', 'digistore' ),
			'sky'   => __( 'Sky / Blue', 'digistore' ),
			'dark'  => __( 'Neutral', 'digistore' ),
		);

		/* ============================================================
		 * SECTION 1 — Hero & Channels
		 * ============================================================ */
		$s_hero = 's_sup_contact_hero';
		$add( 'show_breadcrumb', __( 'Show breadcrumb', 'digistore' ), $s_hero, 'checkbox' );
		$add( 'hero_eyebrow', __( 'Eyebrow pill', 'digistore' ), $s_hero );
		$add( 'hero_title', __( 'Heading (HTML allowed — wrap highlight in <span class="u grad">…</span>)', 'digistore' ), $s_hero, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'hero_sub', __( 'Subtitle (HTML allowed)', 'digistore' ), $s_hero, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'crumb_home', __( 'Breadcrumb: home label', 'digistore' ), $s_hero );
		$add( 'crumb_current', __( 'Breadcrumb: current label', 'digistore' ), $s_hero );
		$add( 'show_channels', __( 'Show channel cards', 'digistore' ), $s_hero, 'checkbox' );
		for ( $n = 1; $n <= 4; $n++ ) {
			$add( 'ch' . $n . '_show', sprintf( __( 'Channel %d: show', 'digistore' ), $n ), $s_hero, 'checkbox' );
			$add( 'ch' . $n . '_icon', sprintf( __( 'Channel %d: icon (FA class or emoji)', 'digistore' ), $n ), $s_hero, 'text', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ), ), 'digistore_sanitize_icon' );
			$add( 'ch' . $n . '_tone', sprintf( __( 'Channel %d: icon color', 'digistore' ), $n ), $s_hero, 'select', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ),  'choices' => $tones ) );
			$add( 'ch' . $n . '_title', sprintf( __( 'Channel %d: title', 'digistore' ), $n ), $s_hero, 'text', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ) ) );
			$add( 'ch' . $n . '_desc', sprintf( __( 'Channel %d: description', 'digistore' ), $n ), $s_hero, 'textarea', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ) ) );
			$add( 'ch' . $n . '_link', sprintf( __( 'Channel %d: link text', 'digistore' ), $n ), $s_hero, 'text', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ) ) );
			$add( 'ch' . $n . '_url', sprintf( __( 'Channel %d: link URL (mailto:, tel:, wa.me, #anchor or page)', 'digistore' ), $n ), $s_hero, 'text', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ), ), 'digistore_sanitize_url_allow_anchor' );
			$add( 'ch' . $n . '_avail', sprintf( __( 'Channel %d: availability badge (empty = hide)', 'digistore' ), $n ), $s_hero, 'text', array( 'active_callback' => digistore_contact_row_active( 'ch', $n ) ) );
		}

		/* ============================================================
		 * SECTION 2 — Form & Fields
		 * ============================================================ */
		$s_form = 's_sup_contact_form';
		$add( 'form_eyebrow', __( 'Form eyebrow', 'digistore' ), $s_form );
		$add( 'form_title', __( 'Form heading', 'digistore' ), $s_form );
		$add( 'form_note', __( 'Form note (HTML allowed, {reply_time} token)', 'digistore' ), $s_form, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'reply_time', __( 'Reply time (used in note & success message)', 'digistore' ), $s_form );
		$add( 'subject_label', __( 'Subject pills label', 'digistore' ), $s_form );

		$subject_ids = digistore_contact_subject_ids();
		foreach ( $subject_ids as $i => $sid ) {
			$n = $i + 1;
			$add( 'subj' . $n . '_show', sprintf( __( 'Category %d: show', 'digistore' ), $n ), $s_form, 'checkbox' );
			$add( 'subj' . $n . '_label', sprintf( __( 'Category %d: label', 'digistore' ), $n ), $s_form, 'text', array( 'active_callback' => digistore_contact_row_active( 'subj', $n ) ) );
			$add( 'subj' . $n . '_icon', sprintf( __( 'Category %d: icon (emoji or FA class)', 'digistore' ), $n ), $s_form, 'text', array( 'active_callback' => digistore_contact_row_active( 'subj', $n ), ), 'digistore_sanitize_icon' );
			$add( 'subj' . $n . '_email', sprintf( __( 'Category %d: route to email (empty = default inbox)', 'digistore' ), $n ), $s_form, 'email', array( 'active_callback' => digistore_contact_row_active( 'subj', $n ), ), 'sanitize_email' );
		}

		$add( 'lbl_first', __( 'Label: first name', 'digistore' ), $s_form );
		$add( 'ph_first', __( 'Placeholder: first name', 'digistore' ), $s_form );
		$add( 'lbl_last', __( 'Label: last name', 'digistore' ), $s_form );
		$add( 'ph_last', __( 'Placeholder: last name', 'digistore' ), $s_form );
		$add( 'lbl_email', __( 'Label: email', 'digistore' ), $s_form );
		$add( 'ph_email', __( 'Placeholder: email', 'digistore' ), $s_form );
		$add( 'hint_email', __( 'Hint under email', 'digistore' ), $s_form );
		$add( 'show_phone', __( 'Show phone field', 'digistore' ), $s_form, 'checkbox' );
		$add( 'lbl_phone', __( 'Label: phone', 'digistore' ), $s_form );
		$add( 'ph_phone', __( 'Placeholder: phone', 'digistore' ), $s_form );
		$add( 'tag_optional', __( 'Optional tag', 'digistore' ), $s_form );
		$add( 'tag_if_applies', __( 'If-applicable tag', 'digistore' ), $s_form );
		$add( 'lbl_orders', __( 'Label: customer orders select', 'digistore' ), $s_form );
		$add( 'lbl_products', __( 'Label: product select', 'digistore' ), $s_form );
		$add( 'opt_none_orders', __( 'Orders select: empty option', 'digistore' ), $s_form );
		$add( 'opt_none_prods', __( 'Product select: empty option', 'digistore' ), $s_form );
		$add( 'lbl_order', __( 'Label: manual order/product reference', 'digistore' ), $s_form );
		$add( 'ph_order', __( 'Placeholder: manual reference', 'digistore' ), $s_form );
		$add( 'lbl_ref', __( 'Label: reference field', 'digistore' ), $s_form );
		$add( 'ref_hint', __( 'Hint: under the reference field', 'digistore' ), $s_form );
		$add( 'lbl_msg', __( 'Label: message', 'digistore' ), $s_form );
		$add( 'ph_msg', __( 'Placeholder: message', 'digistore' ), $s_form );
		$add( 'msg_min', __( 'Minimum message length', 'digistore' ), $s_form, 'number', array( 'input_attrs' => array( 'min' => 5, 'max' => 200, 'step' => 1 ) ) );
		$add( 'msg_max', __( 'Maximum message length', 'digistore' ), $s_form, 'number', array( 'input_attrs' => array( 'min' => 300, 'max' => 10000, 'step' => 100 ) ) );
		$add( 'show_counter', __( 'Show character counter', 'digistore' ), $s_form, 'checkbox' );
		$add( 'counter_fmt', __( 'Counter format ({count} / {max} characters)', 'digistore' ), $s_form );
		$add( 'privacy_text', __( 'Privacy consent text (HTML allowed, {privacy_url} token)', 'digistore' ), $s_form, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'privacy_url', __( 'Privacy policy URL', 'digistore' ), $s_form, 'text', array(), 'digistore_sanitize_url_allow_anchor' );
		$add( 'captcha_label', __( 'Human check label', 'digistore' ), $s_form );
		$add( 'submit_text', __( 'Submit button text', 'digistore' ), $s_form );
		$add( 'security_note', __( 'Security note under the button', 'digistore' ), $s_form, 'textarea' );

		foreach ( array(
			'err_first'   => __( 'Error: first name', 'digistore' ),
			'err_last'    => __( 'Error: last name', 'digistore' ),
			'err_email'   => __( 'Error: email', 'digistore' ),
			'err_msg'     => __( 'Error: message ({min} token)', 'digistore' ),
			'err_subject' => __( 'Error: subject', 'digistore' ),
			'err_privacy' => __( 'Error: privacy consent', 'digistore' ),
			'err_captcha' => __( 'Error: captcha', 'digistore' ),
			'err_fix'     => __( 'Error: generic (toast)', 'digistore' ),
			'err_slow'    => __( 'Error: submitted too fast', 'digistore' ),
			'err_rate'    => __( 'Error: rate limit reached', 'digistore' ),
		) as $key => $label ) {
			$add( $key, $label, $s_form );
		}

		$add( 'success_title', __( 'Success: heading', 'digistore' ), $s_form );
		$add( 'success_msg', __( 'Success: message ({name} {email} {subject} {ref} {reply_time})', 'digistore' ), $s_form, 'textarea' );
		$add( 'success_ref', __( 'Success: ticket label', 'digistore' ), $s_form );
		$add( 'btn_home', __( 'Success: store button', 'digistore' ), $s_form );
		$add( 'btn_again', __( 'Success: send-another button', 'digistore' ), $s_form );
		$add( 'toast_sent', __( 'Success: toast message', 'digistore' ), $s_form );
		$add( 'copied_msg', __( 'Toast: ticket ID copied', 'digistore' ), $s_form );

		/* ============================================================
		 * SECTION 3 — Offices, Hours & Social
		 * ============================================================ */
		$s_info = 's_sup_contact_offices';
		$add( 'show_rail', __( 'Show information sidebar', 'digistore' ), $s_info, 'checkbox' );
		$add( 'offices_title', __( 'Offices card: heading', 'digistore' ), $s_info );
		$add( 'offices_icon', __( 'Offices card: icon', 'digistore' ), $s_info, 'text', array(), 'digistore_sanitize_icon' );
		for ( $n = 1; $n <= 3; $n++ ) {
			$add( 'office' . $n . '_show', sprintf( __( 'Office %d: show', 'digistore' ), $n ), $s_info, 'checkbox' );
			$add( 'office' . $n . '_name', sprintf( __( 'Office %d: name', 'digistore' ), $n ), $s_info );
			$add( 'office' . $n . '_addr', sprintf( __( 'Office %d: address (one line per row)', 'digistore' ), $n ), $s_info, 'textarea' );
			$add( 'office' . $n . '_icon', sprintf( __( 'Office %d: icon', 'digistore' ), $n ), $s_info, 'text', array(), 'digistore_sanitize_icon' );
			$add( 'office' . $n . '_tone', sprintf( __( 'Office %d: icon color', 'digistore' ), $n ), $s_info, 'select', array( 'choices' => $tones ) );
		}
		$add( 'hours_title', __( 'Hours card: heading', 'digistore' ), $s_info );
		$add( 'hours_icon', __( 'Hours card: icon', 'digistore' ), $s_info, 'text', array(), 'digistore_sanitize_icon' );
		for ( $n = 1; $n <= 4; $n++ ) {
			$add( 'hours' . $n . '_label', sprintf( __( 'Hours row %d: label', 'digistore' ), $n ), $s_info );
			$add( 'hours' . $n . '_value', sprintf( __( 'Hours row %d: value', 'digistore' ), $n ), $s_info );
			$add( 'hours' . $n . '_live', sprintf( __( 'Hours row %d: highlight as "live"', 'digistore' ), $n ), $s_info, 'checkbox' );
		}
		$add( 'social_title', __( 'Social card: heading', 'digistore' ), $s_info );
		$add( 'social_icon', __( 'Social card: icon', 'digistore' ), $s_info, 'text', array(), 'digistore_sanitize_icon' );
		foreach ( array(
			'x'  => __( 'X / Twitter URL', 'digistore' ),
			'fb' => __( 'Facebook URL', 'digistore' ),
			'li' => __( 'LinkedIn URL', 'digistore' ),
			'ig' => __( 'Instagram URL', 'digistore' ),
			'yt' => __( 'YouTube URL', 'digistore' ),
			'gh' => __( 'GitHub URL', 'digistore' ),
		) as $skey => $slabel ) {
			$add( 'social_' . $skey, $slabel, $s_info, 'text', array(), 'digistore_sanitize_url_allow_anchor' );
		}
		$add( 'promo_show', __( 'Show promo card', 'digistore' ), $s_info, 'checkbox' );
		$add( 'promo_title', __( 'Promo: heading', 'digistore' ), $s_info );
		$add( 'promo_icon', __( 'Promo: icon', 'digistore' ), $s_info, 'text', array(), 'digistore_sanitize_icon' );
		$add( 'promo_text', __( 'Promo: text', 'digistore' ), $s_info, 'textarea' );
		$add( 'promo_btn', __( 'Promo: button text', 'digistore' ), $s_info );
		$add( 'promo_url', __( 'Promo: button URL', 'digistore' ), $s_info, 'text', array(), 'digistore_sanitize_url_allow_anchor' );

		/* ============================================================
		 * SECTION 4 — Map
		 * ============================================================ */
		$s_map = 's_sup_contact_map';
		$add( 'show_map', __( 'Show map section', 'digistore' ), $s_map, 'checkbox' );
		$add( 'map_eyebrow', __( 'Eyebrow', 'digistore' ), $s_map );
		$add( 'map_title', __( 'Heading (HTML allowed)', 'digistore' ), $s_map, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'map_embed', __( 'Map embed URL (Google Maps "Share → Embed a map" src)', 'digistore' ), $s_map, 'textarea', array(), 'esc_url_raw' );
		$add( 'map_card_show', __( 'Show floating map card', 'digistore' ), $s_map, 'checkbox' );
		$add( 'map_card_title', __( 'Map card: title', 'digistore' ), $s_map );
		$add( 'map_card_addr', __( 'Map card: address (one line per row)', 'digistore' ), $s_map, 'textarea' );
		$add( 'map_dir_btn', __( 'Map card: button text', 'digistore' ), $s_map );
		$add( 'map_dir_url', __( 'Map card: directions URL', 'digistore' ), $s_map, 'text', array(), 'digistore_sanitize_url_allow_anchor' );

		/* ============================================================
		 * SECTION 5 — FAQ
		 * ============================================================ */
		$s_faq = 's_sup_contact_faq';
		$add( 'show_faq', __( 'Show FAQ section', 'digistore' ), $s_faq, 'checkbox' );
		$add( 'faq_eyebrow', __( 'Eyebrow', 'digistore' ), $s_faq );
		$add( 'faq_title', __( 'Heading (HTML allowed)', 'digistore' ), $s_faq, 'textarea', array(), 'digistore_sanitize_html' );
		$add( 'faq_sub', __( 'Subtitle', 'digistore' ), $s_faq, 'textarea' );
		for ( $n = 1; $n <= 8; $n++ ) {
			$add( 'faq' . $n . '_q', sprintf( __( 'FAQ %d: question (empty = hide)', 'digistore' ), $n ), $s_faq );
			$add( 'faq' . $n . '_a', sprintf( __( 'FAQ %d: answer (basic HTML allowed)', 'digistore' ), $n ), $s_faq, 'textarea', array(), 'digistore_sanitize_html' );
		}

		/* ============================================================
		 * SECTION 6 — CTA & Newsletter
		 * ============================================================ */
		$s_cta = 's_sup_contact_cta';
		$add( 'show_cta', __( 'Show CTA section', 'digistore' ), $s_cta, 'checkbox' );
		$add( 'cta_eyebrow', __( 'Eyebrow', 'digistore' ), $s_cta );
		$add( 'cta_title', __( 'Heading', 'digistore' ), $s_cta );
		$add( 'cta_sub', __( 'Subtitle', 'digistore' ), $s_cta, 'textarea' );
		$add( 'cta_ph', __( 'Email placeholder', 'digistore' ), $s_cta );
		$add( 'cta_btn', __( 'Subscribe button', 'digistore' ), $s_cta );
		$add( 'cta_t1', __( 'Trust item 1', 'digistore' ), $s_cta );
		$add( 'cta_t2', __( 'Trust item 2', 'digistore' ), $s_cta );
		$add( 'cta_t3', __( 'Trust item 3', 'digistore' ), $s_cta );

		/* ============================================================
		 * SECTION 7 — Email Routing & Anti-Spam
		 * ============================================================ */
		$s_route = 's_sup_contact_email';
		$add( 'form_enable', __( 'Enable form submissions', 'digistore' ), $s_route, 'checkbox' );
		$add( 'mail_to', __( 'Support inbox email (empty = WordPress admin email)', 'digistore' ), $s_route, 'email', array(), 'sanitize_email' );
		$add( 'mail_prefix', __( 'Email subject prefix', 'digistore' ), $s_route );
		$add( 'store_ticket', __( 'Save support-related submissions as tickets', 'digistore' ), $s_route, 'checkbox' );
		$add( 'ticket_subjects', __( 'Ticket-routed inquiry types (comma-separated slugs)', 'digistore' ), $s_route );
		$add( 'honeypot_enable', __( 'Anti-spam: honeypot field', 'digistore' ), $s_route, 'checkbox' );
		$add( 'captcha_enable', __( 'Anti-spam: math human check', 'digistore' ), $s_route, 'checkbox' );
		$add( 'min_seconds', __( 'Anti-spam: minimum seconds before submit (0 = off)', 'digistore' ), $s_route, 'number', array( 'input_attrs' => array( 'min' => 0, 'max' => 30, 'step' => 1 ) ) );
		$add( 'rate_max', __( 'Rate limit: max submissions per window', 'digistore' ), $s_route, 'number', array( 'input_attrs' => array( 'min' => 1, 'max' => 50, 'step' => 1 ) ) );
		$add( 'rate_window', __( 'Rate limit: window (minutes)', 'digistore' ), $s_route, 'number', array( 'input_attrs' => array( 'min' => 1, 'max' => 1440, 'step' => 1 ) ) );

		/* ============================================================
		 * SECTION 8 — WhatsApp
		 * ============================================================ */
		$s_wa = 's_sup_contact_wa';
		$add( 'wa_show', __( 'Show WhatsApp button in the form', 'digistore' ), $s_wa, 'checkbox' );
		$add( 'wa_label', __( 'WhatsApp button text', 'digistore' ), $s_wa );
		$add( 'wa_msg', __( 'Pre-filled message template', 'digistore' ), $s_wa, 'textarea' );

		/* ============================================================
		 * SECTION 9 — Appearance (color / type / space / radius / shadow)
		 * ============================================================ */
		$s_look = 's_sup_contact_style';
		$wp_customize->add_setting(
			'digistore_contact_accent',
			array(
				'default'           => '#6C63F1',
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'digistore_contact_accent',
				array(
					'label'   => __( 'Accent color (pills, links, gradients)', 'digistore' ),
					'section' => $s_look,
				)
			)
		);
		$add( 'type_scale', __( 'Typography scale', 'digistore' ), $s_look, 'select', array(
			'choices' => array(
				'default' => __( 'Default', 'digistore' ),
				'compact' => __( 'Compact (−10%)', 'digistore' ),
				'large'   => __( 'Large (+12%)', 'digistore' ),
			),
		) );
		$add( 'sec_spacing', __( 'Section spacing', 'digistore' ), $s_look, 'select', array(
			'choices' => array(
				'default' => __( 'Default', 'digistore' ),
				'compact' => __( 'Compact', 'digistore' ),
				'roomy'   => __( 'Roomy', 'digistore' ),
			),
		) );
		$add( 'radius_card', __( 'Card corner radius (px, 0–40)', 'digistore' ), $s_look, 'number', array( 'input_attrs' => array( 'min' => 0, 'max' => 40, 'step' => 1 ) ) );
		$add( 'radius_input', __( 'Input corner radius (px, 0–28)', 'digistore' ), $s_look, 'number', array( 'input_attrs' => array( 'min' => 0, 'max' => 28, 'step' => 1 ) ) );
		$add( 'shadow', __( 'Card shadow', 'digistore' ), $s_look, 'select', array(
			'choices' => array(
				'default' => __( 'Default (elevated)', 'digistore' ),
				'soft'    => __( 'Soft', 'digistore' ),
				'strong'  => __( 'Strong', 'digistore' ),
				'none'    => __( 'None (flat)', 'digistore' ),
			),
		) );
		$add( 'map_height', __( 'Map height (px, 240–560)', 'digistore' ), $s_look, 'number', array( 'input_attrs' => array( 'min' => 240, 'max' => 560, 'step' => 10 ) ) );

		/* ============================================================
		 * SECTION 10 — Layout, Visibility & Order
		 * ============================================================ */
		$s_layout = 's_sup_contact_layout';
		$add( 'order', __( 'Section order', 'digistore' ), $s_layout, 'text', array(), 'digistore_sanitize_contact_order' );
		$add( 'show_hero', __( 'Show hero section', 'digistore' ), $s_layout, 'checkbox' );
		$add( 'show_form', __( 'Show form section', 'digistore' ), $s_layout, 'checkbox' );
		$add( 'channels_cols', __( 'Channel cards columns (desktop)', 'digistore' ), $s_layout, 'select', array(
			'choices' => array(
				'auto' => __( 'Responsive (4 → 2 → 1)', 'digistore' ),
				'2'    => __( '2 columns', 'digistore' ),
				'3'    => __( '3 columns', 'digistore' ),
				'4'    => __( '4 columns', 'digistore' ),
			),
		) );
		$add( 'rail_sticky', __( 'Sticky information sidebar (desktop)', 'digistore' ), $s_layout, 'checkbox' );
		$add( 'rail_cols', __( 'Sidebar cards on desktop', 'digistore' ), $s_layout, 'select', array(
			'choices' => array(
				'auto' => __( '1 column (2 on tablet, like reference)', 'digistore' ),
				'1'    => __( '1 column', 'digistore' ),
				'2'    => __( '2 columns', 'digistore' ),
			),
		) );
		$add( 'faq_cols', __( 'FAQ columns (desktop)', 'digistore' ), $s_layout, 'select', array(
			'choices' => array(
				'auto' => __( '2 columns (1 on tablet)', 'digistore' ),
				'1'    => __( '1 column', 'digistore' ),
				'2'    => __( '2 columns', 'digistore' ),
			),
		) );
	}
}
add_action( 'customize_register', 'digistore_contact_customize_register' );

/* ------------------------------------------------------------------ */
/* Dynamic page CSS (appearance settings → CSS variables)              */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_contact_hex_ink' ) ) {
	/**
	 * Darken a hex color until it is safe for text/buttons (WCAG AA).
	 *
	 * Targets relative luminance <= 0.15, which gives >= ~4.6:1 against
	 * white and >= ~4.6:1 against the brand-50 tint — so the returned
	 * "ink" shade can be used both as text color on light backgrounds
	 * and as button background under white text.
	 *
	 * @param string $hex Seven-character hex color.
	 * @return string Darker hex color (uppercase), or the default ink on failure.
	 */
	function digistore_contact_hex_ink( $hex ) {
		$hex = sanitize_hex_color( $hex );
		if ( ! $hex ) {
			return '#5A4FE0';
		}

		$r0 = hexdec( substr( $hex, 1, 2 ) );
		$g0 = hexdec( substr( $hex, 3, 2 ) );
		$b0 = hexdec( substr( $hex, 5, 2 ) );

		$chan = static function ( $c ) {
			$c /= 255;
			return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		};
		$rel = static function ( $r, $g, $b ) use ( $chan ) {
			return 0.2126 * $chan( $r ) + 0.7152 * $chan( $g ) + 0.0722 * $chan( $b );
		};

		for ( $f = 1.0; $f >= 0.30; $f -= 0.05 ) {
			$r = (int) round( $r0 * $f );
			$g = (int) round( $g0 * $f );
			$b = (int) round( $b0 * $f );
			if ( $rel( $r, $g, $b ) <= 0.15 ) {
				return sprintf( '#%02X%02X%02X', $r, $g, $b );
			}
		}

		return sprintf( '#%02X%02X%02X', (int) round( $r0 * 0.30 ), (int) round( $g0 * 0.30 ), (int) round( $b0 * 0.30 ) );
	}
}

if ( ! function_exists( 'digistore_contact_inline_css' ) ) {
	function digistore_contact_inline_css() {
		if ( ! function_exists( 'digistore_contact_is_page' ) || ! digistore_contact_is_page() ) {
			return;
		}

		$accent  = sanitize_hex_color( digistore_contact_get( 'accent' ) );
		$accent  = $accent ? $accent : '#6C63F1';
		$ink     = digistore_contact_hex_ink( $accent );
		$scale   = digistore_sanitize_contact_select( digistore_contact_get( 'type_scale' ), array( 'default', 'compact', 'large' ), 'default' );
		$spacing = digistore_sanitize_contact_select( digistore_contact_get( 'sec_spacing' ), array( 'default', 'compact', 'roomy' ), 'default' );
		$shadow  = digistore_sanitize_contact_select( digistore_contact_get( 'shadow' ), array( 'default', 'soft', 'strong', 'none' ), 'default' );

		$tscale   = array( 'default' => 1, 'compact' => 0.9, 'large' => 1.12 );
		$sec_pad  = array(
			'default' => 'clamp(50px,6vw,80px)',
			'compact' => 'clamp(34px,4vw,52px)',
			'roomy'   => 'clamp(64px,8vw,104px)',
		);
		$shadows = array(
			'default' => 'var(--sh-3)',
			'soft'    => 'var(--sh-1)',
			'strong'  => 'var(--sh-4)',
			'none'    => 'none',
		);

		$radius   = max( 0, min( 40, (int) digistore_contact_get( 'radius_card' ) ) );
		$radius_in = max( 0, min( 28, (int) digistore_contact_get( 'radius_input' ) ) );
		$map_h    = max( 240, min( 560, (int) digistore_contact_get( 'map_height' ) ) );

		$css  = '.cpage{';
		$css .= '--c-accent:' . esc_attr( $accent ) . ';';
		$css .= '--c-accent-ink:' . esc_attr( $ink ) . ';';
		$css .= '--c-tscale:' . esc_attr( $tscale[ $scale ] ) . ';';
		$css .= '--c-sec:' . esc_attr( $sec_pad[ $spacing ] ) . ';';
		$css .= '--c-radius:' . $radius . 'px;';
		$css .= '--c-radius-in:' . $radius_in . 'px;';
		$css .= '--c-card-sh:' . $shadows[ $shadow ] . ';';
		$css .= '--c-map-h:' . $map_h . 'px;';
		$css .= '}';

		// Accent retint (only when it differs from the global brand color).
		// --brand-600 drives eyebrow text and .btn backgrounds under white
		// text, so it must use the WCAG-safe ink shade, not the raw accent.
		if ( '#6c63f1' !== strtolower( $accent ) ) {
			$css .= '.cpage{--brand-500:' . esc_attr( $accent ) . ';--brand-600:' . esc_attr( $ink ) . ';--g-brand:linear-gradient(135deg,' . esc_attr( $accent ) . ' 0%,#9B7BFF 100%)}';
		}

		// Typography + spacing + shadow application.
		$css .= '.cpage .c-hero h1{font-size:calc(clamp(2rem,4.2vw,3rem)*var(--c-tscale))}';
		$css .= '.cpage .sec-head h2{font-size:calc(clamp(1.5rem,3vw,2.2rem)*var(--c-tscale))}';
		$css .= '.cpage .formcard__hd h2{font-size:calc(clamp(1.3rem,2.6vw,1.7rem)*var(--c-tscale))}';
		$css .= '.cpage .sec{padding-block:var(--c-sec)}';
		$css .= '.cpage .ch,.cpage .info-card{border-radius:var(--c-radius);box-shadow:var(--c-card-sh)}';
		$css .= '.cpage .formcard,.cpage .map-wrap{border-radius:calc(var(--c-radius) + 8px);box-shadow:var(--c-card-sh)}';
		$css .= '.cpage .input,.cpage .captcha-box input{border-radius:var(--c-radius-in)}';

		// Layout variants.
		$ch_cols = digistore_sanitize_contact_select( digistore_contact_get( 'channels_cols' ), array( 'auto', '2', '3', '4' ), 'auto' );
		if ( 'auto' !== $ch_cols ) {
			$css .= '@media(min-width:1101px){.cpage .channels{grid-template-columns:repeat(' . (int) $ch_cols . ',1fr)}}';
		}
		$rail_cols = digistore_sanitize_contact_select( digistore_contact_get( 'rail_cols' ), array( 'auto', '1', '2' ), 'auto' );
		if ( 'auto' !== $rail_cols ) {
			$css .= '@media(min-width:901px){.cpage .info-rail{grid-template-columns:repeat(' . (int) $rail_cols . ',1fr)}}';
		}
		if ( ! digistore_contact_get( 'rail_sticky' ) ) {
			$css .= '@media(min-width:901px){.cpage .info-rail{position:static}}';
		}
		$faq_cols = digistore_sanitize_contact_select( digistore_contact_get( 'faq_cols' ), array( 'auto', '1', '2' ), 'auto' );
		if ( 'auto' !== $faq_cols ) {
			$css .= '@media(min-width:901px){.cpage .faq-grid{grid-template-columns:repeat(' . (int) $faq_cols . ',1fr)}}';
		}

		echo '<style id="digistore-contact-css">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — sanitized above.
	}
}
add_action( 'wp_head', 'digistore_contact_inline_css', 28 );
