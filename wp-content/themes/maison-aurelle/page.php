<?php
/**
 * Default page template.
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
		$maison_aurelle_is_wc = function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( $maison_aurelle_is_wc ? 'ma-wc-page' : 'ma-page' ); ?>>
			<header class="ma-page-header ma-container<?php echo $maison_aurelle_is_wc ? ' ma-page-header--compact' : ''; ?>">
				<?php
				if ( ! $maison_aurelle_is_wc ) {
					maison_aurelle_breadcrumbs();
				}
				the_title( '<h1 class="ma-page-title">', '</h1>' );
				if ( has_excerpt() && ! $maison_aurelle_is_wc ) {
					echo '<p class="ma-page-intro">' . esc_html( get_the_excerpt() ) . '</p>';
				}
				?>
			</header>
			<div class="entry-content ma-prose ma-container<?php echo $maison_aurelle_is_wc ? ' ma-container--wc' : ' ma-container--narrow'; ?>">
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
		</article>
		<?php
		if ( ! $maison_aurelle_is_wc && ( comments_open() || get_comments_number() ) ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
