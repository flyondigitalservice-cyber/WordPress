<?php
/**
 * Template Name: Policy / Legal
 * Template Post Type: page
 *
 * Long-form text with an automatic table of contents built from H2 headings.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();

	// Add ids to H2 headings and collect them for the table of contents.
	$maison_aurelle_toc     = array();
	$maison_aurelle_content = (string) apply_filters( 'the_content', get_the_content() );
	$maison_aurelle_content = (string) preg_replace_callback(
		'#<h2([^>]*)>(.*?)</h2>#is',
		static function ( array $m ) use ( &$maison_aurelle_toc ): string {
			$text = wp_strip_all_tags( $m[2] );
			$id   = 'section-' . sanitize_title( $text );
			if ( str_contains( $m[1], 'id=' ) ) {
				return $m[0];
			}
			$maison_aurelle_toc[] = array( $id, $text );
			return '<h2' . $m[1] . ' id="' . esc_attr( $id ) . '">' . $m[2] . '</h2>';
		},
		$maison_aurelle_content
	);
	?>
	<main id="primary" class="site-main ma-tpl-legal">
		<header class="ma-page-header ma-container">
			<?php maison_aurelle_breadcrumbs(); ?>
			<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
			<p class="ma-page-meta">
				<?php
				/* translators: %s: date. */
				printf( esc_html__( 'Last updated %s', 'maison-aurelle' ), esc_html( get_the_modified_date() ) );
				?>
			</p>
		</header>
		<div class="ma-container ma-legal">
			<?php if ( count( $maison_aurelle_toc ) > 1 ) : ?>
				<nav class="ma-legal__toc" aria-label="<?php esc_attr_e( 'On this page', 'maison-aurelle' ); ?>">
					<p class="ma-eyebrow"><?php esc_html_e( 'On this page', 'maison-aurelle' ); ?></p>
					<ol>
						<?php foreach ( $maison_aurelle_toc as [ $id, $text ] ) : ?>
							<li><a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $text ); ?></a></li>
						<?php endforeach; ?>
					</ol>
				</nav>
			<?php endif; ?>
			<article <?php post_class( 'entry-content ma-prose' ); ?>>
				<?php echo $maison_aurelle_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content. ?>
			</article>
		</div>
	</main>
	<?php
endwhile;
get_footer();
