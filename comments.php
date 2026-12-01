<?php
/**
 * The template for displaying comments
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}
?>

<div id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h3 class="comments-title">
			<?php
			$digistore_comment_count = (int) get_comments_number();
			if ( 1 === $digistore_comment_count ) {
				printf(
					/* translators: 1: title. */
					esc_html__( 'One response to &ldquo;%1$s&rdquo;', 'digistore' ),
					'<span>' . wp_kses_post( get_the_title() ) . '</span>'
				);
			} else {
				printf(
					/* translators: 1: comment count number, 2: title. */
					esc_html( _nx( '%1$s response to &ldquo;%2$s&rdquo;', '%1$s responses to &ldquo;%2$s&rdquo;', $digistore_comment_count, 'comments title', 'digistore' ) ),
					number_format_i18n( $digistore_comment_count ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'<span>' . wp_kses_post( get_the_title() ) . '</span>'
				);
			}
			?>
		</h3>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_navigation();

		if ( ! comments_open() ) :
			?>
			<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'digistore' ); ?></p>
			<?php
		endif;

	endif; // Check for have_comments().

	$GLOBALS['digistore_comments_tpl'] = true;
	comment_form(
		array(
			'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title">',
			'title_reply_after'  => '</h3>',
			'class_submit'       => 'btn btn--brand',
		)
	);
	$GLOBALS['digistore_comments_tpl'] = false;
	?>
</div><!-- #comments -->
