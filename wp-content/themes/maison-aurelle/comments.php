<?php
/**
 * Comments template (Journal).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="ma-comments ma-container ma-container--narrow">
	<?php if ( have_comments() ) : ?>
		<h2 class="ma-section-title">
			<?php
			$maison_aurelle_count = get_comments_number();
			/* translators: %d: number of comments. */
			echo esc_html( sprintf( _n( '%d response', '%d responses', $maison_aurelle_count, 'maison-aurelle' ), $maison_aurelle_count ) );
			?>
		</h2>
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
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'maison-aurelle' ); ?></p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'class_submit'       => 'ma-btn ma-btn--dark',
			'title_reply_before' => '<h2 id="reply-title" class="comment-reply-title ma-section-title">',
			'title_reply_after'  => '</h2>',
		)
	);
	?>
</section>
