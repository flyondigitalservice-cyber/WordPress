<?php
/**
 * Product archive (shop, categories, attribute archives, product search).
 *
 * Override of woocommerce/templates/archive-product.php.
 *
 * @package Maison_Aurelle
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

do_action( 'woocommerce_before_main_content' );

get_template_part( 'template-parts/product/archive-header' );

do_action( 'woocommerce_archive_description' );

echo '<div class="ma-container ma-shop__body">';

if ( woocommerce_product_loop() ) {
	do_action( 'woocommerce_before_shop_loop' );

	get_template_part( 'template-parts/product/toolbar' );

	woocommerce_product_loop_start();

	if ( wc_get_loop_prop( 'total' ) ) {
		while ( have_posts() ) {
			the_post();
			do_action( 'woocommerce_shop_loop' );
			wc_get_template_part( 'content', 'product' );
		}
	}

	woocommerce_product_loop_end();

	do_action( 'woocommerce_after_shop_loop' );
} else {
	get_template_part( 'template-parts/product/toolbar' );
	do_action( 'woocommerce_no_products_found' );
}

echo '</div>';

get_template_part( 'template-parts/product/filters' );

do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );
