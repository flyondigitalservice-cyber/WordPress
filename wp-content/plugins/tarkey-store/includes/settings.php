<?php
/**
 * Store settings: contact numbers and wholesale terms the client can edit.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setting definitions: key => label, help, default.
 */
function tarkey_setting_fields() {
	return array(
		'whatsapp'      => array( __( 'WhatsApp number', 'tarkey-store' ), __( 'With country code, digits only. Leave empty to hide every WhatsApp button.', 'tarkey-store' ), '919892464787' ),
		'phone'         => array( __( 'Phone shown on the site', 'tarkey-store' ), '', '+91 98924 64787' ),
		'instagram'     => array( __( 'Instagram link', 'tarkey-store' ), '', 'https://www.instagram.com/tarkey.in/' ),
		'moq'           => array( __( 'Wholesale minimum pieces', 'tarkey-store' ), '', '60' ),
		'enquiry_email' => array( __( 'Send enquiries to', 'tarkey-store' ), __( 'Leave empty to use the site admin email.', 'tarkey-store' ), '' ),
		'announcement'  => array( __( 'Announcement bar', 'tarkey-store' ), __( 'Leave empty to show the free delivery and cash on delivery terms from WooCommerce.', 'tarkey-store' ), '' ),
	);
}

/**
 * Read one setting, falling back to its default until it is saved.
 */
function tarkey_option( $key ) {
	$fields = tarkey_setting_fields();
	$saved  = get_option( 'tarkey_store', array() );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return (string) $saved[ $key ];
	}
	return isset( $fields[ $key ] ) ? $fields[ $key ][2] : '';
}

/**
 * A wa.me link with a ready message, or an empty string when no number is set.
 * Print it with esc_attr(): esc_url() drops the line breaks in the message.
 */
function tarkey_whatsapp_url( $message = '' ) {
	$number = preg_replace( '/\D/', '', tarkey_option( 'whatsapp' ) );
	if ( ! $number ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	return $message ? $url . '?text=' . rawurlencode( $message ) : $url;
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'tarkey_store',
			'tarkey_store',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $input ) {
					$input = is_array( $input ) ? $input : array();
					$out   = array();
					foreach ( tarkey_setting_fields() as $key => $field ) {
						$value = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : '';
						if ( 'instagram' === $key ) {
							$out[ $key ] = esc_url_raw( $value );
						} elseif ( 'enquiry_email' === $key ) {
							$out[ $key ] = sanitize_email( $value );
						} elseif ( in_array( $key, array( 'whatsapp', 'moq' ), true ) ) {
							$out[ $key ] = preg_replace( '/\D/', '', $value );
						} else {
							$out[ $key ] = sanitize_text_field( $value );
						}
					}
					return $out;
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'Tarkey store', 'tarkey-store' ), __( 'Tarkey store', 'tarkey-store' ), 'manage_options', 'tarkey-store', 'tarkey_settings_page' );
	}
);

/**
 * Settings screen.
 */
function tarkey_settings_page() {
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tarkey store', 'tarkey-store' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'tarkey_store' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( tarkey_setting_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="tk-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<input class="regular-text" id="tk-<?php echo esc_attr( $key ); ?>" name="tarkey_store[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( tarkey_option( $key ) ); ?>">
							<?php if ( $field[1] ) : ?>
								<p class="description"><?php echo esc_html( $field[1] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
