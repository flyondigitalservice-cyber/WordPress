<?php
/**
 * Announcement bar with rotating messages.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'announcement_enable' ) ) {
	return;
}

$messages = array_values( array_filter( array_map( 'trim', explode( '|', (string) maison_aurelle_mod( 'announcement_text' ) ) ) ) );
if ( ! $messages ) {
	return;
}
$url = (string) maison_aurelle_mod( 'announcement_url' );
?>
<div class="ma-announcement" role="region" aria-label="<?php esc_attr_e( 'Announcements', 'maison-aurelle' ); ?>">
	<div class="ma-announcement__track" data-rotator>
		<?php foreach ( $messages as $i => $message ) : ?>
			<p class="ma-announcement__item<?php echo 0 === $i ? ' is-active' : ''; ?>"<?php echo 0 === $i ? '' : ' aria-hidden="true"'; ?>>
				<?php if ( $url ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $message ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $message ); ?>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
	</div>
</div>
