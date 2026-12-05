<?php
/**
 * Journal card.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'ma-post-card' ); ?>>
	<a class="ma-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( 'maison-aurelle-landscape', array( 'sizes' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw' ) );
		} else {
			echo '<span class="ma-post-card__placeholder"></span>';
		}
		?>
	</a>
	<div class="ma-post-card__body">
		<?php maison_aurelle_entry_meta(); ?>
		<h3 class="ma-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="ma-post-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<a class="ma-link-arrow" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: title. */ __( 'Read: %s', 'maison-aurelle' ), get_the_title() ) ); ?>"><?php esc_html_e( 'Read the story', 'maison-aurelle' ); ?><?php maison_aurelle_the_icon( 'arrow' ); ?></a>
	</div>
</article>
