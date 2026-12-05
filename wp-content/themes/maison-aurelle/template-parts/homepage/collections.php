<?php
/**
 * Featured collections — three tall editorial cards.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'collections_enable' ) ) {
	return;
}

$auto = array( 1 => 'lumiere', 2 => 'sillage', 3 => 'aube' );
?>
<section class="ma-section ma-collections" aria-label="<?php echo esc_attr( (string) maison_aurelle_mod( 'collections_title' ) ); ?>">
	<div class="ma-container">
		<?php maison_aurelle_section_heading( (string) maison_aurelle_mod( 'collections_title' ), __( 'Maison Aurelle', 'maison-aurelle' ) ); ?>
		<div class="ma-collections__grid">
			<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
				<?php
				$title = (string) maison_aurelle_mod( "collection_{$i}_title" );
				if ( ! $title ) {
					continue;
				}
				$url = maison_aurelle_url( "collection_{$i}_url", maison_aurelle_term_url( $auto[ $i ], array( 'pa_collection', 'product_cat' ) ) );
				?>
				<a class="ma-collection-card" href="<?php echo esc_url( $url ); ?>" data-reveal style="--delay: <?php echo (int) ( ( $i - 1 ) * 120 ); ?>ms">
					<span class="ma-collection-card__media">
						<?php maison_aurelle_image( "collection_{$i}_image", "collection-{$i}.webp", 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 900px) 33vw, 85vw' ) ); ?>
					</span>
					<span class="ma-collection-card__body">
						<span class="ma-collection-card__title"><?php echo esc_html( $title ); ?></span>
						<span class="ma-collection-card__text"><?php echo esc_html( (string) maison_aurelle_mod( "collection_{$i}_text" ) ); ?></span>
						<span class="ma-link-arrow"><?php esc_html_e( 'Discover', 'maison-aurelle' ); ?><?php maison_aurelle_the_icon( 'arrow' ); ?></span>
					</span>
				</a>
			<?php endfor; ?>
		</div>
	</div>
</section>
