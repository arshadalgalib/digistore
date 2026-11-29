<?php
/**
 * DigiStore KB — Single article (Docs Pro layout).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( ! get_theme_mod( 'digistore_kb_sticky_nav', true ) ) {
	add_filter( 'body_class', static function( $classes ) {
		$classes[] = 'kbp-nosticky';
		return $classes;
	} );
}

while ( have_posts() ) :
	the_post();
	$id = get_the_ID();
	$icon = get_post_meta( $id, '_dkb_icon', true ) ?: 'fa-solid fa-file-lines';
	$version = get_post_meta( $id, '_dkb_version', true );
	$fresh = get_post_meta( $id, '_dkb_freshness', true ) ?: 'current';
	$difficulty = get_post_meta( $id, '_dkb_difficulty', true );
	$rt = (int) get_post_meta( $id, '_dkb_reading_time', true );
	$video = get_post_meta( $id, '_dkb_video_url', true );
	$products = dkb_article_products( $id );
	$attach = get_post_meta( $id, '_dkb_attachments', true );
	if ( ! is_array( $attach ) ) { $attach = array(); }
	list( $toc_html, $content_with_ids ) = dkb_toc( get_the_content() );
	$content_html = dkb_enhance_content( $content_with_ids );
	$meta_toc = get_post_meta( $id, '_dkb_show_toc', true );
	$show_toc = get_theme_mod( 'digistore_kb_show_toc', true ) && '' !== $toc_html && '0' !== $meta_toc;
	$cats = get_the_terms( $id, dkb_cat_tax() );
	$tags = get_the_terms( $id, DKB_TAG );
	$stats = dkb_feedback_stats( $id );
	list( $prev_id, $next_id ) = dkb_prev_next( $id );
	$related = get_theme_mod( 'digistore_kb_show_related', true ) ? dkb_related_articles( $id, 3 ) : array();
	if ( ! $related ) {
		$latest = new WP_Query( dkb_base_args( array( 'posts_per_page' => 3, 'no_found_rows' => true, 'post__not_in' => array( $id ) ) ) );
		foreach ( $latest->posts as $p ) {
			if ( dkb_can_view( $p->ID ) ) {
				$related[] = $p->ID;
			}
		}
	}
	$views = (int) get_post_meta( $id, '_dkb_views', true );
	$fresh_labels = dkb_statuses();
	$diff_labels = dkb_difficulties();
	$cat_name = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : __( 'Documentation', 'digistore' );
	$cat_url  = ( $cats && ! is_wp_error( $cats ) ) ? dkb_cat_link( $cats[0] ) : dkb_archive_url();
	$side_nav = dkb_side_nav();
	?>

	<div class="dkb kbp">
		<div class="dkb-progress" aria-hidden="true"><span></span></div>

		<header class="kbp-hero">
			<div class="wrap kbp-hero__in">
				<?php if ( get_theme_mod( 'digistore_kb_show_breadcrumbs', true ) ) { echo dkb_breadcrumbs( $id ); } ?>
				<a class="kbp-eyebrow rv" href="<?php echo esc_url( $cat_url ); ?>"><i class="<?php echo esc_attr( $icon ); ?>"></i> <?php echo esc_html( $cat_name ); ?></a>
				<h1 class="rv" style="--d:1"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="kbp-lede rv" style="--d:2"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<?php if ( get_theme_mod( 'digistore_kb_show_meta', true ) ) : ?>
					<div class="kbp-meta rv" style="--d:3">
						<span><i class="fa-regular fa-calendar"></i> <?php echo esc_html( get_the_modified_date() ); ?></span>
						<?php if ( $rt ) : ?><span><i class="fa-regular fa-clock"></i> <?php printf( esc_html__( '%d min read', 'digistore' ), $rt ); ?></span><?php endif; ?>
						<?php if ( $version ) : ?><span class="kbp-ver"><i class="fa-solid fa-code-branch"></i> v<?php echo esc_html( ltrim( $version, 'vV' ) ); ?></span><?php endif; ?>
						<?php if ( $difficulty && isset( $diff_labels[ $difficulty ] ) ) : ?><span class="kbp-dot kbp-dot--<?php echo esc_attr( $difficulty ); ?>"></span><span><?php echo esc_html( $diff_labels[ $difficulty ] ); ?></span><?php endif; ?>
						<span><i class="fa-regular fa-eye"></i> <?php echo esc_html( number_format_i18n( $views ) ); ?></span>
						<?php if ( 'current' !== $fresh ) : ?><span class="kbp-flag kbp-flag--<?php echo esc_attr( $fresh ); ?>"><?php echo esc_html( $fresh_labels[ $fresh ] ?? $fresh ); ?></span><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</header>

		<div class="wrap kbp-layout<?php echo get_theme_mod( 'digistore_kb_show_sidebar', true ) ? '' : ' kbp-layout--noside'; ?>">
			<?php if ( get_theme_mod( 'digistore_kb_show_sidebar', true ) ) : ?>
			<button class="kbp-drawer-btn" aria-expanded="false"><i class="fa-solid fa-bars"></i> <?php esc_html_e( 'Docs menu', 'digistore' ); ?></button>
			<div class="kbp-scrim" aria-hidden="true"></div>

			<aside class="kbp-side" aria-label="<?php esc_attr_e( 'Documentation menu', 'digistore' ); ?>">
				<div class="kbp-side__in">
					<a class="kbp-search" href="<?php echo esc_url( dkb_archive_url() ); ?>"><i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Search docs…', 'digistore' ); ?></a>
					<nav class="kbp-nav">
						<?php foreach ( $side_nav as $section ) :
							$open = false;
							foreach ( array_merge( $section['articles'], array() ) as $a ) {
								if ( (int) $a['id'] === (int) $id ) { $open = true; break; }
							}
							if ( ! $open ) {
								foreach ( $section['children'] as $ch ) {
									foreach ( $ch['articles'] as $a ) {
										if ( (int) $a['id'] === (int) $id ) { $open = true; break 2; }
									}
								}
							}
							?>
							<div class="kbp-nav__sec<?php echo $open ? ' is-open' : ''; ?>">
								<a class="kbp-nav__head" href="<?php echo esc_url( dkb_cat_link( get_term( $section['id'] ) ) ); ?>">
									<i class="<?php echo esc_attr( $section['icon'] ); ?>"></i> <?php echo esc_html( $section['name'] ); ?>
									<span><?php echo esc_html( $section['count'] ); ?></span>
								</a>
								<?php if ( $section['articles'] ) : ?>
									<ul>
										<?php foreach ( $section['articles'] as $a ) : ?>
											<li class="<?php echo (int) $a['id'] === (int) $id ? 'is-active' : ''; ?>"><a href="<?php echo esc_url( $a['url'] ); ?>"><?php echo esc_html( $a['title'] ); ?></a></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php foreach ( $section['children'] as $ch ) :
									if ( ! $ch['articles'] ) continue;
									?>
									<p class="kbp-nav__sub"><?php echo esc_html( $ch['name'] ); ?></p>
									<ul>
										<?php foreach ( $ch['articles'] as $a ) : ?>
											<li class="<?php echo (int) $a['id'] === (int) $id ? 'is-active' : ''; ?>"><a href="<?php echo esc_url( $a['url'] ); ?>"><?php echo esc_html( $a['title'] ); ?></a></li>
										<?php endforeach; ?>
									</ul>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</nav>
					<a class="kbp-all" href="<?php echo esc_url( dkb_archive_url() ); ?>"><?php esc_html_e( 'View all documentation', 'digistore' ); ?> →</a>
				</div>
			</aside>
			<?php endif; ?>

			<div class="kbp-main">
				<article class="dkb-article kbp-article" itemscope itemtype="https://schema.org/Article">
					<?php if ( $show_toc ) : ?>
						<details class="dkb-toc-mobile">
							<summary><i class="fa-solid fa-list"></i> <?php esc_html_e( 'On this page', 'digistore' ); ?></summary>
							<?php echo $toc_html; // phpcs:ignore ?>
						</details>
					<?php endif; ?>

					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="dkb-article__thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
					<?php endif; ?>

					<?php if ( $video && get_theme_mod( 'digistore_kb_show_video', true ) ) : ?>
						<div class="dkb-video">
							<?php echo wp_oembed_get( esc_url( $video ), array( 'width' => 800 ) ) ?: '<a class="dkb-btn dkb-btn--ghost" href="' . esc_url( $video ) . '" target="_blank" rel="noopener"><i class="fa-solid fa-circle-play"></i> ' . esc_html__( 'Watch tutorial', 'digistore' ) . '</a>'; ?>
						</div>
					<?php endif; ?>

					<div class="dkb-article__body kbp-prose" itemprop="articleBody">
						<?php echo apply_filters( 'the_content', $content_html ); // phpcs:ignore ?>
					</div>

					<?php if ( $tags && ! is_wp_error( $tags ) ) : ?>
						<div class="dkb-tags">
							<?php foreach ( $tags as $tg ) : ?>
								<a href="<?php echo esc_url( get_term_link( $tg ) ); ?>">#<?php echo esc_html( $tg->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="dkb-share">
						<span><?php esc_html_e( 'Share:', 'digistore' ); ?></span>
						<button type="button" class="dkb-share__btn dkb-share__copy"><i class="fa-solid fa-link"></i> <?php esc_html_e( 'Copy link', 'digistore' ); ?></button>
						<a class="dkb-share__btn" href="https://twitter.com/intent/tweet?text=<?php echo rawurlencode( get_the_title() ); ?>&url=<?php echo rawurlencode( get_permalink() ); ?>" target="_blank" rel="noopener" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a>
						<a class="dkb-share__btn" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( get_permalink() ); ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
						<a class="dkb-share__btn" href="https://wa.me/?text=<?php echo rawurlencode( get_the_title() . ' ' . get_permalink() ); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
					</div>

					<?php if ( $attach && get_theme_mod( 'digistore_kb_show_attachments', true ) ) : ?>
						<div class="dkb-attach">
							<h3><i class="fa-solid fa-paperclip"></i> <?php esc_html_e( 'Attachments & downloads', 'digistore' ); ?></h3>
							<ul>
								<?php foreach ( $attach as $aid ) :
									$url = wp_get_attachment_url( $aid );
									if ( ! $url ) continue;
									?>
									<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i> <span><?php echo esc_html( get_the_title( $aid ) ?: wp_basename( $url ) ); ?></span> <em><?php echo esc_html( get_post_mime_type( $aid ) ); ?></em></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'digistore_kb_show_feedback', true ) ) :
						$meta_fb = get_post_meta( $id, '_dkb_show_feedback', true );
						if ( '' === $meta_fb || '1' === $meta_fb ) :
							?>
							<div class="dkb-feedback kbp-feedback rv" data-article="<?php echo esc_attr( $id ); ?>">
								<div class="kbp-feedback__text">
									<strong><?php esc_html_e( 'Was this helpful?', 'digistore' ); ?></strong>
									<span><?php printf( esc_html__( '%d%% found it useful', 'digistore' ), $stats['rate'] ); ?></span>
								</div>
								<div class="dkb-feedback__btns">
									<button type="button" class="dkb-fb-btn dkb-fb-btn--yes" data-vote="yes">👍 <b class="dkb-fb-yes"><?php echo esc_html( $stats['yes'] ); ?></b></button>
									<button type="button" class="dkb-fb-btn dkb-fb-btn--no" data-vote="no">👎 <b class="dkb-fb-no"><?php echo esc_html( $stats['no'] ); ?></b></button>
								</div>
								<div class="dkb-feedback__more" hidden>
									<select class="dkb-feedback__reason" aria-label="<?php esc_attr_e( 'Feedback reason', 'digistore' ); ?>">
										<option value=""><?php esc_html_e( 'Reason (optional)…', 'digistore' ); ?></option>
										<option value="outdated"><?php esc_html_e( 'Outdated', 'digistore' ); ?></option>
										<option value="unclear"><?php esc_html_e( 'Unclear', 'digistore' ); ?></option>
										<option value="missing"><?php esc_html_e( 'Missing steps', 'digistore' ); ?></option>
										<option value="broken"><?php esc_html_e( 'Something broken', 'digistore' ); ?></option>
									</select>
									<input type="text" class="dkb-feedback__comment" maxlength="500" placeholder="<?php esc_attr_e( 'Suggest an improvement…', 'digistore' ); ?>">
									<button type="button" class="dkb-btn dkb-btn--primary dkb-btn--sm dkb-feedback__send"><?php esc_html_e( 'Send', 'digistore' ); ?></button>
								</div>
								<p class="dkb-feedback__thanks" role="status"></p>
							</div>
						<?php endif; endif; ?>

					<?php if ( get_theme_mod( 'digistore_kb_show_prevnext', true ) && ( $prev_id || $next_id ) ) : ?>
						<nav class="dkb-prevnext kbp-prevnext" aria-label="<?php esc_attr_e( 'More articles', 'digistore' ); ?>">
							<?php if ( $prev_id ) : ?><a class="dkb-prevnext__card" href="<?php echo esc_url( get_permalink( $prev_id ) ); ?>"><small>← <?php esc_html_e( 'Previous', 'digistore' ); ?></small><strong><?php echo esc_html( get_the_title( $prev_id ) ); ?></strong></a>
							<?php else : ?><span></span><?php endif; ?>
							<?php if ( $next_id ) : ?><a class="dkb-prevnext__card dkb-prevnext__next" href="<?php echo esc_url( get_permalink( $next_id ) ); ?>"><small><?php esc_html_e( 'Next', 'digistore' ); ?> →</small><strong><?php echo esc_html( get_the_title( $next_id ) ); ?></strong></a><?php endif; ?>
						</nav>
					<?php endif; ?>
				</article>
			</div>

			<aside class="kbp-rail" aria-label="<?php esc_attr_e( 'Article sidebar', 'digistore' ); ?>">
				<div class="kbp-rail__in">
					<?php if ( $show_toc ) : ?>
						<div class="dkb-side-card dkb-side-toc rv"><p class="kbp-rail__label"><?php esc_html_e( 'On this page', 'digistore' ); ?></p><?php echo preg_replace( '/<p class="dkb-toc__title">.*?<\/p>/', '', $toc_html ); // phpcs:ignore ?></div>
					<?php endif; ?>
					<?php if ( $products && get_theme_mod( 'digistore_kb_show_products', true ) ) : ?>
						<div class="dkb-side-card rv" style="--d:1">
							<p class="kbp-rail__label"><?php esc_html_e( 'Related products', 'digistore' ); ?></p>
							<?php foreach ( $products as $pid ) :
								if ( 'publish' !== get_post_status( $pid ) ) continue;
								$thumb = get_the_post_thumbnail( $pid, 'thumbnail' );
								$initial = strtoupper( mb_substr( trim( get_the_title( $pid ) ), 0, 1 ) );
								?>
								<a class="dkb-mini-prod" href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
									<span class="dkb-mini-prod__img"><?php echo $thumb ? $thumb : '<b>' . esc_html( $initial ? $initial : '•' ) . '</b>'; // phpcs:ignore ?></span>
									<span class="dkb-mini-prod__body"><strong><?php echo esc_html( get_the_title( $pid ) ); ?></strong><em><?php esc_html_e( 'View product →', 'digistore' ); ?></em></span>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<div class="dkb-side-card kbp-help rv" style="--d:2">
						<p class="kbp-rail__label"><?php esc_html_e( 'Need a hand?', 'digistore' ); ?></p>
						<p><?php esc_html_e( 'Real humans, avg. reply under 2 hours.', 'digistore' ); ?></p>
						<a class="dkb-btn dkb-btn--primary dkb-btn--sm" style="width:100%" href="<?php echo esc_url( function_exists( 'dsp_account_url' ) ? dsp_account_url() : home_url( '/my-account/' ) ); ?>"><?php esc_html_e( 'Open a ticket', 'digistore' ); ?></a>
					</div>
				</div>
			</aside>
		</div>

		<?php if ( $related ) : ?>
			<div class="wrap kbp-read">
				<div class="kbp-read__hd"><h2><?php esc_html_e( 'Keep reading', 'digistore' ); ?></h2><a class="dkb-link" href="<?php echo esc_url( dkb_archive_url() ); ?>"><?php esc_html_e( 'All documentation →', 'digistore' ); ?></a></div>
				<div class="kbp-read__grid">
					<?php $ri = 0; foreach ( $related as $rid ) :
						$rcats = get_the_terms( $rid, dkb_cat_tax() );
						$ricon = get_post_meta( $rid, '_dkb_icon', true ) ?: 'fa-solid fa-file-lines';
						$rrt = (int) get_post_meta( $rid, '_dkb_reading_time', true );
						?>
						<a class="kbp-read__card rv" style="--d:<?php echo esc_attr( $ri % 3 ); ?>" href="<?php echo esc_url( get_permalink( $rid ) ); ?>">
							<?php $ri++; ?>
							<span class="kbp-read__icon"><i class="<?php echo esc_attr( $ricon ); ?>"></i></span>
							<?php if ( $rcats && ! is_wp_error( $rcats ) ) : ?><em><?php echo esc_html( $rcats[0]->name ); ?></em><?php endif; ?>
							<strong><?php echo esc_html( get_the_title( $rid ) ); ?></strong>
							<small><?php echo esc_html( wp_trim_words( has_excerpt( $rid ) ? get_the_excerpt( $rid ) : wp_strip_all_tags( get_post_field( 'post_content', $rid ) ), 14, '…' ) ); ?></small>
							<span class="kbp-read__meta"><?php if ( $rrt ) : ?><?php printf( esc_html__( '%d min', 'digistore' ), $rrt ); ?> · <?php endif; ?><?php esc_html_e( 'Read →', 'digistore' ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( get_theme_mod( 'digistore_kb_show_backtop', true ) && ! get_theme_mod( 'digistore_footer_backtop', true ) ) : ?>
		<button class="dkb-top" aria-label="<?php esc_attr_e( 'Back to top', 'digistore' ); ?>" hidden><i class="fa-solid fa-arrow-up"></i></button>
	<?php endif; ?>

<?php endwhile; ?>

<?php get_footer(); ?>
