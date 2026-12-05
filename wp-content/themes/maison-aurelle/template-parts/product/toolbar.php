<?php
/**
 * Shop toolbar: filter drawer toggle, result count, active filters, sorting.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$active = maison_aurelle_active_filters();
?>
<div class="ma-toolbar">
	<div class="ma-toolbar__start">
		<button type="button" class="ma-btn ma-btn--outline ma-btn--small ma-toolbar__filter" data-open="filters" aria-controls="ma-filters">
			<?php maison_aurelle_the_icon( 'filter' ); ?>
			<span><?php esc_html_e( 'Filter', 'maison-aurelle' ); ?></span>
			<?php if ( $active ) : ?>
				<span class="ma-toolbar__count"><?php echo esc_html( (string) count( $active ) ); ?></span>
			<?php endif; ?>
		</button>
		<?php if ( wc_get_loop_prop( 'total' ) ) : ?>
			<p class="ma-toolbar__results woocommerce-result-count">
				<?php
				$total = (int) wc_get_loop_prop( 'total' );
				/* translators: %d: number of products. */
				echo esc_html( sprintf( _n( '%d piece', '%d pieces', $total, 'maison-aurelle' ), $total ) );
				?>
			</p>
		<?php endif; ?>
	</div>

	<?php if ( $active ) : ?>
		<ul class="ma-toolbar__active" aria-label="<?php esc_attr_e( 'Active filters', 'maison-aurelle' ); ?>">
			<?php foreach ( $active as $chip ) : ?>
				<li><a class="ma-chip ma-chip--removable" href="<?php echo esc_url( $chip['url'] ); ?>"><?php echo esc_html( $chip['label'] ); ?><?php maison_aurelle_the_icon( 'close', __( 'Remove filter', 'maison-aurelle' ) ); ?></a></li>
			<?php endforeach; ?>
			<li><a class="ma-toolbar__clear" href="<?php echo esc_url( maison_aurelle_archive_base_url() ); ?>"><?php esc_html_e( 'Clear all', 'maison-aurelle' ); ?></a></li>
		</ul>
	<?php endif; ?>

	<div class="ma-toolbar__end">
		<?php woocommerce_catalog_ordering(); ?>
	</div>
</div>
