<?php
/**
 * DigiStore — Sample Data & Fallback Defaults
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns default product items if no database products exist yet.
 */
function digistore_get_default_products() {
	return array(
		array(
			'id'        => 1,
			'cat'       => 'wp-theme',
			'cat_label' => 'WordPress Theme',
			'title'     => 'BusinessPro — Corporate WordPress Theme',
			'desc'      => 'A polished multipurpose theme for agencies and corporate sites with 12 demos.',
			'price'     => 49,
			'old_price' => 79,
			'rating'    => 4.8,
			'sales'     => 1240,
			'badge'     => 'Hot',
			'badge_type'=> 'hot',
			'img'       => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 2,
			'cat'       => 'wp-plugin',
			'cat_label' => 'WordPress Plugin',
			'title'     => 'SEO Master Pro — Advanced SEO Toolkit',
			'desc'      => 'Schema, sitemaps, redirects and real-time content scoring in one plugin.',
			'price'     => 39,
			'old_price' => 59,
			'rating'    => 5.0,
			'sales'     => 890,
			'badge'     => 'New',
			'badge_type'=> 'new',
			'img'       => 'https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 3,
			'cat'       => 'laravel',
			'cat_label' => 'Laravel Script',
			'title'     => 'AdminPanel Pro — Laravel Dashboard Kit',
			'desc'      => 'Roles, permissions, CRUD generator, charts and dark mode out of the box.',
			'price'     => 69,
			'old_price' => 99,
			'rating'    => 4.7,
			'sales'     => 650,
			'badge'     => 'Top rated',
			'badge_type'=> 'top',
			'img'       => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 4,
			'cat'       => 'php',
			'cat_label' => 'PHP Script',
			'title'     => 'MultiStore — Multi-Vendor Marketplace',
			'desc'      => 'Complete vendor onboarding, commissions, payouts and order management.',
			'price'     => 59,
			'old_price' => 99,
			'rating'    => 4.3,
			'sales'     => 430,
			'badge'     => '-40%',
			'badge_type'=> 'sale',
			'img'       => 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 5,
			'cat'       => 'elementor',
			'cat_label' => 'Elementor Kit',
			'title'     => 'Agency Kit — 50+ Elementor Templates',
			'desc'      => 'Pixel-perfect pages, hero sections and blocks you can mix and match.',
			'price'     => 29,
			'old_price' => 49,
			'rating'    => 5.0,
			'sales'     => 780,
			'badge'     => 'New',
			'badge_type'=> 'new',
			'img'       => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 6,
			'cat'       => 'wp-theme',
			'cat_label' => 'WordPress Theme',
			'title'     => 'BlogMaster — Magazine & Blog Theme',
			'desc'      => 'Editorial layouts, AMP-ready templates and a built-in newsletter block.',
			'price'     => 45,
			'old_price' => 69,
			'rating'    => 4.6,
			'sales'     => 950,
			'badge'     => 'Hot',
			'badge_type'=> 'hot',
			'img'       => 'https://images.unsplash.com/photo-1522199755839-a2bacb67c546?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 7,
			'cat'       => 'laravel',
			'cat_label' => 'Laravel Script',
			'title'     => 'SaaS Builder — Laravel Starter Kit',
			'desc'      => 'Multi-tenancy, Stripe subscriptions, teams and billing portal included.',
			'price'     => 89,
			'old_price' => 149,
			'rating'    => 4.9,
			'sales'     => 340,
			'badge'     => 'Top rated',
			'badge_type'=> 'top',
			'img'       => 'https://images.unsplash.com/photo-1556155092-490a1ba16284?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 8,
			'cat'       => 'wp-plugin',
			'cat_label' => 'WordPress Plugin',
			'title'     => 'WooBooster — Speed & Conversion Plugin',
			'desc'      => 'Lazy checkout, upsells, cart recovery and one-click performance tuning.',
			'price'     => 35,
			'old_price' => 50,
			'rating'    => 4.5,
			'sales'     => 560,
			'badge'     => '-30%',
			'badge_type'=> 'sale',
			'img'       => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 9,
			'cat'       => 'php',
			'cat_label' => 'PHP Script',
			'title'     => 'CRM Plus — Customer Management System',
			'desc'      => 'Leads, deals, invoices and email automation with a clean modern UI.',
			'price'     => 79,
			'old_price' => 129,
			'rating'    => 4.9,
			'sales'     => 720,
			'badge'     => 'Hot',
			'badge_type'=> 'hot',
			'img'       => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 10,
			'cat'       => 'elementor',
			'cat_label' => 'Elementor Kit',
			'title'     => 'Startup Landing Kit — 20 Page Templates',
			'desc'      => 'Conversion-focused landing pages for SaaS, apps and product launches.',
			'price'     => 25,
			'old_price' => 40,
			'rating'    => 4.7,
			'sales'     => 410,
			'badge'     => '',
			'badge_type'=> '',
			'img'       => 'https://images.unsplash.com/photo-1547658719-da2b51169166?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 11,
			'cat'       => 'wp-theme',
			'cat_label' => 'WordPress Theme',
			'title'     => 'FolioX — Creative Portfolio Theme',
			'desc'      => 'Case-study layouts, smooth transitions and a drag-and-drop project builder.',
			'price'     => 42,
			'old_price' => 65,
			'rating'    => 4.8,
			'sales'     => 520,
			'badge'     => '',
			'badge_type'=> '',
			'img'       => 'https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=800&q=80&auto=format&fit=crop',
		),
		array(
			'id'        => 12,
			'cat'       => 'php',
			'cat_label' => 'PHP Script',
			'title'     => 'BookIt — Appointment Booking System',
			'desc'      => 'Calendars, staff scheduling, reminders and online payment support.',
			'price'     => 55,
			'old_price' => 85,
			'rating'    => 4.6,
			'sales'     => 380,
			'badge'     => 'New',
			'badge_type'=> 'new',
			'img'       => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=800&q=80&auto=format&fit=crop',
		),
	);
}

/**
 * Returns default categories.
 */
function digistore_get_default_categories() {
	return array(
		array(
			'slug'  => 'wp-theme',
			'title' => 'WordPress Themes',
			'desc'  => 'Agencies, corporate, blogs, creative portfolios and WooCommerce shops.',
			'count' => '48 items',
			'icon'  => 'fa-brands fa-wordpress',
			'bg'    => 'var(--brand-50)',
			'color' => 'var(--brand-600)',
		),
		array(
			'slug'  => 'wp-plugin',
			'title' => 'WordPress Plugins',
			'desc'  => 'SEO, performance tuning, cart optimizers and marketing automation.',
			'count' => '34 items',
			'icon'  => 'fa-solid fa-plug',
			'bg'    => 'var(--mint-50)',
			'color' => 'var(--mint-500)',
		),
		array(
			'slug'  => 'laravel',
			'title' => 'Laravel Scripts',
			'desc'  => 'Production SaaS boilerplates, administrative dashboards, APIs and billing.',
			'count' => '26 items',
			'icon'  => 'fa-brands fa-laravel',
			'bg'    => 'var(--pink-50)',
			'color' => 'var(--pink-500)',
		),
		array(
			'slug'  => 'php',
			'title' => 'PHP Scripts',
			'desc'  => 'Marketplaces, booking engines, CRM systems, directories and utilities.',
			'count' => '52 items',
			'icon'  => 'fa-brands fa-php',
			'bg'    => 'var(--sky-50)',
			'color' => 'var(--sky-500)',
		),
		array(
			'slug'  => 'elementor',
			'title' => 'Elementor Templates',
			'desc'  => 'Drag-and-drop page kits, landing pages and modular component blocks.',
			'count' => '65 items',
			'icon'  => 'fa-brands fa-elementor',
			'bg'    => 'var(--amber-50)',
			'color' => 'var(--amber-500)',
		),
		array(
			'slug'  => 'mobile-app',
			'title' => 'Mobile Apps & UI Kits',
			'desc'  => 'Flutter apps, React Native templates, Figma design systems & icon sets.',
			'count' => '39 items',
			'icon'  => 'fa-solid fa-mobile-screen',
			'bg'    => 'var(--surface-3)',
			'color' => 'var(--text)',
		),
	);
}

/**
 * Returns default services.
 */
function digistore_get_default_services() {
	return array(
		array(
			'title' => 'Custom Website Build',
			'desc'  => 'From wireframe to deployment: modern corporate websites, custom eCommerce and bespoke web applications.',
			'price' => '$499',
			'icon'  => 'fa-solid fa-code',
			'bg'    => 'var(--brand-50)',
			'color' => 'var(--brand-600)',
			'tags'  => array( 'Next.js / WordPress', 'Mobile responsive', 'SEO optimized' ),
		),
		array(
			'title' => 'Research Paper Support',
			'desc'  => 'Academic formatting (IEEE, APA, Harvard), LaTeX typesetting, technical review and data visualization.',
			'price' => '$79',
			'icon'  => 'fa-solid fa-graduation-cap',
			'bg'    => 'var(--pink-50)',
			'color' => 'var(--pink-500)',
			'tags'  => array( 'Plagiarism check', 'LaTeX / Word', 'Fast turnaround' ),
		),
		array(
			'title' => 'Document Translation',
			'desc'  => 'Certified human translation across 50+ language pairs. Software localization, legal papers and marketing copy.',
			'price' => '$29',
			'icon'  => 'fa-solid fa-language',
			'bg'    => 'var(--mint-50)',
			'color' => 'var(--mint-500)',
			'tags'  => array( 'Native speakers', 'Certified options', 'Context accuracy' ),
		),
		array(
			'title' => 'WordPress Care & Speed',
			'desc'  => 'Performance audit, Core Web Vitals optimization, database cleanup, malware removal and 24/7 uptime monitoring.',
			'price' => '$149',
			'icon'  => 'fa-solid fa-screwdriver-wrench',
			'bg'    => 'var(--sky-50)',
			'color' => 'var(--sky-500)',
			'tags'  => array( '90+ PageSpeed', 'Security hardening', 'Cloudflare setup' ),
		),
		array(
			'title' => 'Bug Fixing & Troubleshooting',
			'desc'  => 'Stuck on a tricky PHP error, CSS layout glitch, API integration failure, or database issue? Fixed in 24 hours.',
			'price' => '$49',
			'icon'  => 'fa-solid fa-bug-slash',
			'bg'    => 'var(--amber-50)',
			'color' => 'var(--amber-500)',
			'tags'  => array( '24-hour fix', 'Zero downtime', 'Root cause report' ),
		),
		array(
			'title' => 'Theme & Script Setup',
			'desc'  => 'Purchased a theme or script here or elsewhere? We install it on your server, import demo data, and configure everything.',
			'price' => '$39',
			'icon'  => 'fa-solid fa-cloud-arrow-up',
			'bg'    => 'var(--surface-3)',
			'color' => 'var(--text)',
			'tags'  => array( 'Server config', 'Demo import', 'SSL setup' ),
		),
	);
}

/**
 * Returns default pricing plans.
 */
function digistore_get_default_pricing() {
	return array(
		array(
			'name'       => 'Starter',
			'desc'       => 'Perfect for solo developers and freelance creators starting out.',
			'price_m'    => '$19',
			'price_y'    => '$12',
			'period'     => '/month',
			'featured'   => false,
			'badge'      => '',
			'features'   => array(
				'5 product downloads / month',
				'Personal projects',
				'Regular bug-fix updates',
				'Standard email support',
				'Community forum access',
			),
			'cta'        => 'Get started',
			'btn_class'  => 'btn--outline',
		),
		array(
			'name'       => 'Pro Creator',
			'desc'       => 'Our most popular plan for active agencies and high-output builders.',
			'price_m'    => '$49',
			'price_y'    => '$32',
			'period'     => '/month',
			'featured'   => true,
			'badge'      => 'Most popular',
			'features'   => array(
				'Unlimited downloads on all items',
				'Client projects',
				'Lifetime updates included',
				'Priority 2-hour support',
				'Access to beta releases',
				'1 free custom service setup / year',
			),
			'cta'        => 'Start free trial',
			'btn_class'  => 'btn--brand',
		),
		array(
			'name'       => 'Agency Studio',
			'desc'       => 'For development shops and enterprises requiring multi-seat access.',
			'price_m'    => '$129',
			'price_y'    => '$89',
			'period'     => '/month',
			'featured'   => false,
			'badge'      => '',
			'features'   => array(
				'Unlimited downloads + team seats',
				'Resale & SaaS projects',
				'Direct Slack support channel',
				'Custom invoice billing',
				'2 free bespoke site audits / year',
				'Dedicated account manager',
			),
			'cta'        => 'Talk to sales',
			'btn_class'  => 'btn--outline',
		),
	);
}

/**
 * Returns default reviews.
 */
function digistore_get_default_reviews() {
	return array(
		array(
			'author'  => 'Marcus Vance',
			'role'    => 'CTO at HyperScale',
			'company' => 'Agency Founder',
			'rating'  => 5.0,
			'avatar'  => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&q=80&auto=format&fit=crop',
			'quote'   => 'BusinessPro saved us literally three weeks of sprint time. Clean architecture, zero bloat, and the code quality passed our rigorous security review on day one.',
		),
		array(
			'author'  => 'Elena Rostova',
			'role'    => 'Lead Frontend Engineer',
			'company' => 'Fintech Labs',
			'rating'  => 5.0,
			'avatar'  => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=100&q=80&auto=format&fit=crop',
			'quote'   => 'The Laravel starter kits from DigiStore are the cleanest I have ever worked with. Great database schema, comprehensive migrations, and top-tier support.',
		),
		array(
			'author'  => 'David Chen',
			'role'    => 'Independent Creator',
			'company' => 'Bootstrapped Founder',
			'rating'  => 5.0,
			'avatar'  => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&q=80&auto=format&fit=crop',
			'quote'   => 'I had a critical bug on my eCommerce client site at 10 PM. Used DigiStore’s troubleshooting service and it was diagnosed and patched before sunrise.',
		),
		array(
			'author'  => 'Sophia Martinez',
			'role'    => 'Design Director',
			'company' => 'Studio North',
			'rating'  => 5.0,
			'avatar'  => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&q=80&auto=format&fit=crop',
			'quote'   => 'The UI kits and Elementor templates are pixel-perfect. We use them for every new client pitch to mock up interactive prototypes in record time.',
		),
	);
}

/**
 * Returns default FAQs.
 */
function digistore_get_default_faqs() {
	return array(
		array(
			'q' => 'How do I download my products after purchase?',
			'a' => 'Instantly! Immediately after completing checkout, you will receive direct download links on your screen as well as an order confirmation email with access to your downloads.',
		),
		array(
			'q' => 'Can I use purchased items on client websites?',
			'a' => 'Yes! Both our Standard and Extended plans permit usage on commercial client projects. Standard plans cover single end products, while Extended plans allow distribution inside monetized SaaS applications.',
		),
		array(
			'q' => 'Are lifetime updates really included?',
			'a' => 'Yes. Whenever a creator releases an update, bug fix, or new compatibility release, you can download it directly from your My Account dashboard at no extra charge forever.',
		),
		array(
			'q' => 'What is your refund policy?',
			'a' => 'We offer a no-questions-asked 30-day money-back guarantee. If any product has a defect that our support team cannot resolve, you will receive a 100% full refund.',
		),
		array(
			'q' => 'How does the custom service request workflow work?',
			'a' => 'After submitting your project requirements via our contact form, our technical lead reviews the scope and sends a transparent proposal within 6 hours. Work begins immediately upon confirmation.',
		),
		array(
			'q' => 'Is WooCommerce required to use this theme?',
			'a' => 'No! DigiStore includes native digital marketplace capabilities out of the box with zero plugins. However, if you do install WooCommerce, DigiStore automatically enhances and styles WooCommerce seamlessly!',
		),
	);
}
