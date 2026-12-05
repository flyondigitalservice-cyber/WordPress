<?php
/**
 * Best sellers — horizontal product rail.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_has_woocommerce() || ! maison_aurelle_mod( 'bestsellers_enable' ) ) {
	return;
}
?>
<section class="ma-section ma-bestsellers" aria-label="<?php echo esc_attr( (string) maison_aurelle_mod( 'bestsellers_title' ) ); ?>">
	<div class="ma-container">
		<?php maison_aurelle_section_heading( (string) maison_aurelle_mod( 'bestsellers_title' ), __( 'Best sellers', 'maison-aurelle' ), maison_aurelle_page_url( 'best-sellers' ), __( 'Shop best sellers', 'maison-aurelle' ) ); ?>
		<div class="ma-rail" data-rail>
			<?php
			maison_aurelle_product_loop(
				array(
					'limit'   => max( 4, min( 12, absint( maison_aurelle_mod( 'bestsellers_count' ) ) ) ),
					'orderby' => array(
						'meta_value_num' => 'DESC',
						'date'           => 'DESC',
					),
					'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				),
				'ma-rail__track'
			);
			?>
			<div class="ma-rail__controls">
				<button type="button" class="ma-icon-btn ma-rail__btn" data-rail-prev aria-label="<?php esc_attr_e( 'Previous products', 'maison-aurelle' ); ?>"><?php maison_aurelle_the_icon( 'arrow-left' ); ?></button>
				<button type="button" class="ma-icon-btn ma-rail__btn" data-rail-next aria-label="<?php esc_attr_e( 'Next products', 'maison-aurelle' ); ?>"><?php maison_aurelle_the_icon( 'arrow' ); ?></button>
			</div>
		</div>
	</div>
</section>
