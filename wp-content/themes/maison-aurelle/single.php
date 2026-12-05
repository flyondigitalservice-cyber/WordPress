<?php
/**
 * Single Journal article.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'ma-article' ); ?>>
			<header class="ma-article__header ma-container">
				<?php maison_aurelle_breadcrumbs(); ?>
				<?php maison_aurelle_entry_meta(); ?>
				<?php the_title( '<h1 class="ma-article__title">', '</h1>' ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="ma-article__dek"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="ma-article__media ma-container">
					<?php the_post_thumbnail( 'maison-aurelle-hero', array( 'sizes' => '(min-width: 1400px) 1320px, 100vw' ) ); ?>
				</figure>
			<?php endif; ?>

			<div class="ma-article__layout ma-container">
				<div class="entry-content ma-prose">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<nav class="page-links">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>
				<?php if ( is_active_sidebar( 'journal' ) ) : ?>
					<aside class="ma-article__aside" aria-label="<?php esc_attr_e( 'Journal sidebar', 'maison-aurelle' ); ?>">
						<?php dynamic_sidebar( 'journal' ); ?>
					</aside>
				<?php endif; ?>
			</div>

			<footer class="ma-article__footer ma-container">
				<?php the_tags( '<p class="ma-tags">', '', '</p>' ); ?>
				<?php
				the_post_navigation(
					array(
						'prev_text' => '<span class="ma-eyebrow">' . esc_html__( 'Previous', 'maison-aurelle' ) . '</span><span class="nav-title">%title</span>',
						'next_text' => '<span class="ma-eyebrow">' . esc_html__( 'Next', 'maison-aurelle' ) . '</span><span class="nav-title">%title</span>',
					)
				);
				?>
			</footer>
		</article>

		<?php
		$maison_aurelle_related = new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => 3,
				'post__not_in'        => array( get_the_ID() ),
				'category__in'        => wp_get_post_categories( get_the_ID() ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( $maison_aurelle_related->post_count < 3 ) {
			$maison_aurelle_related = new WP_Query(
				array(
					'post_type'           => 'post',
					'posts_per_page'      => 3,
					'post__not_in'        => array( get_the_ID() ),
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
		}
		if ( $maison_aurelle_related->have_posts() ) :
			?>
			<section class="ma-section ma-container" aria-labelledby="ma-related-title">
				<header class="ma-section-head"><div><h2 id="ma-related-title" class="ma-section-title"><?php esc_html_e( 'Continue reading', 'maison-aurelle' ); ?></h2></div></header>
				<div class="ma-post-grid">
					<?php
					while ( $maison_aurelle_related->have_posts() ) :
						$maison_aurelle_related->the_post();
						maison_aurelle_post_card();
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
