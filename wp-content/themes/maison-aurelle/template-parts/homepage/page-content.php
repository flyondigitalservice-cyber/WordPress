<?php
/**
 * Optional block content of the static front page.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( 'page' !== get_option( 'show_on_front' ) ) {
	return;
}
$front = get_post( (int) get_option( 'page_on_front' ) );
if ( ! $front || '' === trim( $front->post_content ) ) {
	return;
}
?>
<section class="ma-section ma-home-content">
	<div class="entry-content ma-prose ma-container">
		<?php echo apply_filters( 'the_content', $front->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core content filter. ?>
	</div>
</section>
