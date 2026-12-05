<?php
/**
 * Logo: the Customizer logo when set, otherwise the bundled Maison Aurelle wordmark.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$tag = 'span';

if ( has_custom_logo() ) {
	the_custom_logo();
	echo '<' . $tag . ' class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed tag.
	return;
}

$svg_file = MAISON_AURELLE_DIR . '/assets/images/brand/logo-wordmark.svg';
?>
<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
	<?php
	if ( is_readable( $svg_file ) ) {
		// Theme-bundled SVG (trusted file): outlined wordmark using currentColor.
		echo file_get_contents( $svg_file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		echo '<' . $tag . ' class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo '<' . $tag . ' class="site-logo__text">' . esc_html( get_bloginfo( 'name' ) ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</a>
