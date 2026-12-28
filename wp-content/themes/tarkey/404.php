<?php
/**
 * Not found.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-pad">
	<h1 class="page-title"><?php esc_html_e( 'That page is not on the rail', 'tarkey' ); ?></h1>
	<p class="lead"><?php esc_html_e( 'It may have sold out or moved. The full range is one tap away.', 'tarkey' ); ?></p>
	<p class="actions"><a class="btn" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'Shop shirts', 'tarkey' ); ?></a> <a class="btn btn-line" href="<?php echo esc_url( tarkey_category_url( 'jeans' ) ); ?>"><?php esc_html_e( 'Shop jeans', 'tarkey' ); ?></a></p>
</div>
<?php
get_footer();
