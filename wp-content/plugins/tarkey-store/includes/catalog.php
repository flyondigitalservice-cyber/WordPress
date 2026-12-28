<?php
/**
 * Colour families: every colour is its own product, linked to its siblings by a shared style code.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hex value of a colour term.
 */
function tarkey_term_hex( $term ) {
	$term_id = is_object( $term ) ? $term->term_id : (int) $term;
	$hex     = sanitize_hex_color( (string) get_term_meta( $term_id, 'tarkey_hex', true ) );
	return $hex ? $hex : '#cccccc';
}

/**
 * First colour term of a product.
 */
function tarkey_product_colour( $product_id ) {
	$terms = get_the_terms( $product_id, 'pa_color' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Products in the same colour family, in the order they were added, the current one included.
 */
function tarkey_siblings( $product_id ) {
	$style = get_post_meta( $product_id, '_tarkey_style', true );
	if ( ! $style ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 24,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_tarkey_style', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $style, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

add_action(
	'woocommerce_product_options_general_product_data',
	static function () {
		woocommerce_wp_text_input(
			array(
				'id'          => '_tarkey_style',
				'label'       => __( 'Style code', 'tarkey-store' ),
				'description' => __( 'Give the same code to every colour of one style, for example dobby. They then link to each other as colour swatches.', 'tarkey-store' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_tarkey_colour',
				'label' => __( 'Colour name', 'tarkey-store' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_tarkey_hex',
				'label' => __( 'Swatch colour', 'tarkey-store' ),
				'type'  => 'color',
				'style' => 'width:4rem;height:2rem;padding:2px',
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => '_tarkey_sample',
				'label'       => __( 'Sample photo', 'tarkey-store' ),
				'description' => __( 'The photo is a stand-in. Untick after uploading the real one.', 'tarkey-store' ),
			)
		);
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	static function ( $product ) {
		// Nonce is verified by WooCommerce before this hook runs.
		$style = isset( $_POST['_tarkey_style'] ) ? sanitize_title( wp_unslash( $_POST['_tarkey_style'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$product->update_meta_data( '_tarkey_style', $style );
		$product->update_meta_data( '_tarkey_colour', isset( $_POST['_tarkey_colour'] ) ? sanitize_text_field( wp_unslash( $_POST['_tarkey_colour'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$product->update_meta_data( '_tarkey_hex', isset( $_POST['_tarkey_hex'] ) ? (string) sanitize_hex_color( wp_unslash( $_POST['_tarkey_hex'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$product->update_meta_data( '_tarkey_sample', isset( $_POST['_tarkey_sample'] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification
	}
);

/* Products list: show which photos still have to be replaced. */
add_filter(
	'manage_edit-product_columns',
	static function ( $columns ) {
		$columns['tarkey_sample'] = __( 'Photo', 'tarkey-store' );
		return $columns;
	},
	20
);
add_action(
	'manage_product_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( 'tarkey_sample' === $column ) {
			echo 'yes' === get_post_meta( $post_id, '_tarkey_sample', true ) ? esc_html__( 'Sample', 'tarkey-store' ) : esc_html__( 'Real', 'tarkey-store' );
		}
	},
	10,
	2
);

/* Colour picker on the colour attribute terms. */
add_action(
	'pa_color_add_form_fields',
	static function () {
		wp_nonce_field( 'tarkey_hex', 'tarkey_hex_nonce' );
		echo '<div class="form-field"><label for="tarkey_hex">' . esc_html__( 'Swatch colour', 'tarkey-store' ) . '</label><input type="color" name="tarkey_hex" id="tarkey_hex" value="#cccccc"></div>';
	}
);
add_action(
	'pa_color_edit_form_fields',
	static function ( $term ) {
		echo '<tr class="form-field"><th><label for="tarkey_hex">' . esc_html__( 'Swatch colour', 'tarkey-store' ) . '</label></th><td>';
		wp_nonce_field( 'tarkey_hex', 'tarkey_hex_nonce' );
		echo '<input type="color" name="tarkey_hex" id="tarkey_hex" value="' . esc_attr( tarkey_term_hex( $term ) ) . '"></td></tr>';
	}
);
$tarkey_save_hex = static function ( $term_id ) {
	if ( ! isset( $_POST['tarkey_hex'], $_POST['tarkey_hex_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tarkey_hex_nonce'] ), 'tarkey_hex' ) || ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	$hex = sanitize_hex_color( wp_unslash( $_POST['tarkey_hex'] ) );
	if ( $hex ) {
		update_term_meta( $term_id, 'tarkey_hex', $hex );
	}
};
add_action( 'created_pa_color', $tarkey_save_hex );
add_action( 'edited_pa_color', $tarkey_save_hex );
