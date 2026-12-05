<?php
/**
 * Gifting section with price-ceiling shortcuts into the shop.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'gifting_enable' ) ) {
	return;
}
$tiers = array_filter( array_map( 'absint', explode( ',', (string) maison_aurelle_mod( 'gifting_tiers' ) ) ) );
?>
<section class="ma-section ma-gifting" aria-labelledby="ma-gifting-title">
	<div class="ma-container ma-gifting__grid">
		<div class="ma-gifting__media" data-reveal>
			<?php maison_aurelle_image( 'gifting_image', 'gifting.webp', 'maison-aurelle-landscape', array( 'sizes' => '(min-width: 1024px) 55vw, 100vw' ) ); ?>
		</div>
		<div class="ma-gifting__text" data-reveal style="--delay:120ms">
			<?php maison_aurelle_the_icon( 'gift' ); ?>
			<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'gifting_eyebrow' ) ); ?></p>
			<h2 id="ma-gifting-title" class="ma-display"><?php echo esc_html( (string) maison_aurelle_mod( 'gifting_title' ) ); ?></h2>
			<p><?php echo esc_html( (string) maison_aurelle_mod( 'gifting_text' ) ); ?></p>
			<?php if ( $tiers && maison_aurelle_has_woocommerce() ) : ?>
				<ul class="ma-gift-tiers" role="list">
					<?php foreach ( $tiers as $tier ) : ?>
						<li>
							<a href="<?php echo esc_url( add_query_arg( 'max_price', $tier, maison_aurelle_shop_url() ) ); ?>">
								<span>
									<?php
									/* translators: %s: price. */
									printf( esc_html__( 'Gifts under %s', 'maison-aurelle' ), wp_kses_post( wc_price( $tier, array( 'decimals' => 0 ) ) ) );
									?>
								</span>
								<?php maison_aurelle_the_icon( 'arrow' ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
