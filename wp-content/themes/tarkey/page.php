<?php
/**
 * Pages. Cart, checkout and account use the full width.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
get_header();
$tarkey_wide = class_exists( 'WooCommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'wrap page-pad' . ( $tarkey_wide ? ' is-wide' : '' ) ); ?>>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<div class="<?php echo $tarkey_wide ? 'shop-page' : 'prose'; ?>"><?php the_content(); ?></div>
		<?php if ( ! $tarkey_wide && has_post_thumbnail() ) : ?>
			<figure class="page-pic"><?php the_post_thumbnail( 'large', array( 'sizes' => '(max-width: 960px) 100vw, 40vw' ) ); ?></figure>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
