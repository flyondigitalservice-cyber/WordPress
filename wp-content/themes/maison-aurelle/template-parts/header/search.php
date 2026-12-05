<?php
/**
 * Search dialog with live product suggestions (WooCommerce Store API).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$has_wc = maison_aurelle_has_woocommerce();
?>
<dialog class="ma-search" id="ma-search" aria-label="<?php esc_attr_e( 'Search', 'maison-aurelle' ); ?>">
	<div class="ma-search__inner ma-container">
		<form role="search" method="get" class="ma-search__form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label for="ma-search-input" class="screen-reader-text"><?php esc_html_e( 'Search the boutique', 'maison-aurelle' ); ?></label>
			<?php maison_aurelle_the_icon( 'search' ); ?>
			<input id="ma-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search rings, necklaces, collections…', 'maison-aurelle' ); ?>" autocomplete="off" data-live-search>
			<?php if ( $has_wc ) : ?>
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>
			<button type="button" class="ma-icon-btn" data-close>
				<?php maison_aurelle_the_icon( 'close' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close search', 'maison-aurelle' ); ?></span>
			</button>
		</form>

		<div class="ma-search__results" data-live-results aria-live="polite"></div>

		<?php if ( $has_wc ) : ?>
			<div class="ma-search__suggest">
				<p class="ma-eyebrow"><?php esc_html_e( 'Popular searches', 'maison-aurelle' ); ?></p>
				<ul>
					<?php
					foreach ( array( 'Solitaire', 'Diamond studs', 'Tennis bracelet', 'Gold chain', 'Wedding band' ) as $term ) {
						echo '<li><a href="' . esc_url( add_query_arg( array( 's' => $term, 'post_type' => 'product' ), home_url( '/' ) ) ) . '">' . esc_html( $term ) . '</a></li>';
					}
					?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
</dialog>
