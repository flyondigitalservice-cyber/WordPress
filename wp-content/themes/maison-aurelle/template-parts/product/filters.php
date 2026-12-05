<?php
/**
 * Filter drawer. A plain GET form using WooCommerce's native query vars
 * (filter_{attribute}, query_type_{attribute}, min_price/max_price, orderby),
 * so results are server-rendered, shareable and cache-friendly.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$chosen = WC_Query::get_layered_nav_chosen_attributes();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only query vars.
$min     = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : 0;
$max     = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : 0;
$orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : '';
$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
// phpcs:enable

$categories = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
);
$current_term = is_product_taxonomy() ? get_queried_object() : null;
?>
<dialog class="ma-drawer ma-drawer--left ma-filters" id="ma-filters" aria-label="<?php esc_attr_e( 'Filter products', 'maison-aurelle' ); ?>">
	<form method="get" action="<?php echo esc_url( maison_aurelle_archive_base_url() ); ?>" class="ma-filters__form" data-filters-form>
		<div class="ma-drawer__head">
			<span class="ma-drawer__title"><?php esc_html_e( 'Filter', 'maison-aurelle' ); ?></span>
			<button type="button" class="ma-icon-btn" data-close><?php maison_aurelle_the_icon( 'close' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close filters', 'maison-aurelle' ); ?></span></button>
		</div>

		<div class="ma-drawer__body">
			<?php if ( ! is_wp_error( $categories ) && $categories ) : ?>
				<details class="ma-filter-group" open>
					<summary><?php esc_html_e( 'Category', 'maison-aurelle' ); ?><?php maison_aurelle_the_icon( 'chevron' ); ?></summary>
					<ul class="ma-filter-links">
						<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All jewellery', 'maison-aurelle' ); ?></a></li>
						<?php foreach ( $categories as $category ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $category ) ); ?>"<?php echo ( $current_term instanceof WP_Term && $current_term->term_id === $category->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $category->name ); ?> <span>(<?php echo (int) $category->count; ?>)</span></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>

			<?php foreach ( maison_aurelle_filter_attributes() as $taxonomy => $label ) : ?>
				<?php
				if ( $current_term instanceof WP_Term && $current_term->taxonomy === $taxonomy ) {
					continue; // Already filtered by being on this archive.
				}
				$terms = maison_aurelle_filter_terms( $taxonomy );
				if ( ! $terms ) {
					continue;
				}
				$slug     = wc_attribute_taxonomy_slug( $taxonomy );
				$selected = $chosen[ $taxonomy ]['terms'] ?? array();
				?>
				<details class="ma-filter-group"<?php echo ( $selected || 'pa_metal' === $taxonomy ) ? ' open' : ''; ?>>
					<summary><?php echo esc_html( $label ); ?><?php maison_aurelle_the_icon( 'chevron' ); ?></summary>
					<fieldset>
						<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
						<input type="hidden" name="query_type_<?php echo esc_attr( $slug ); ?>" value="or">
						<?php foreach ( $terms as $term ) : ?>
							<label class="ma-check">
								<input type="checkbox" name="filter_<?php echo esc_attr( $slug ); ?>[]" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( in_array( $term->slug, $selected, true ) ); ?>>
								<?php if ( 'pa_metal' === $taxonomy ) : ?>
									<span class="ma-metal-dot ma-metal-dot--<?php echo esc_attr( $term->slug ); ?>" aria-hidden="true"></span>
								<?php endif; ?>
								<span><?php echo esc_html( $term->name ); ?></span>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</details>
			<?php endforeach; ?>

			<details class="ma-filter-group"<?php echo ( $min || $max ) ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Price', 'maison-aurelle' ); ?><?php maison_aurelle_the_icon( 'chevron' ); ?></summary>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Price', 'maison-aurelle' ); ?></legend>
					<label class="ma-check">
						<input type="radio" name="price_band" value="" <?php checked( ! $min && ! $max ); ?>>
						<span><?php esc_html_e( 'Any price', 'maison-aurelle' ); ?></span>
					</label>
					<?php foreach ( maison_aurelle_price_bands() as [ $band_min, $band_max ] ) : ?>
						<label class="ma-check">
							<input type="radio" name="price_band" value="<?php echo esc_attr( $band_min . '-' . $band_max ); ?>" <?php checked( $min === $band_min && $max === $band_max ); ?>>
							<span><?php echo esc_html( maison_aurelle_price_band_label( $band_min, $band_max ) ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</details>

			<?php if ( $orderby ) : ?>
				<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
			<?php endif; ?>
			<?php if ( $search ) : ?>
				<input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>">
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>

			<?php if ( is_active_sidebar( 'shop-filters' ) ) : ?>
				<div class="ma-filters__widgets"><?php dynamic_sidebar( 'shop-filters' ); ?></div>
			<?php endif; ?>
		</div>

		<div class="ma-drawer__foot">
			<a class="ma-btn ma-btn--outline" href="<?php echo esc_url( maison_aurelle_archive_base_url() ); ?>"><?php esc_html_e( 'Clear', 'maison-aurelle' ); ?></a>
			<button type="submit" class="ma-btn ma-btn--dark"><?php esc_html_e( 'Show results', 'maison-aurelle' ); ?></button>
		</div>
	</form>
</dialog>
