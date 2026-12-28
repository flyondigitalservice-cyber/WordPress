<?php
/**
 * Wholesale and contact enquiries: a plain form, saved in wp-admin and emailed.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_post_type(
			'tarkey_enquiry',
			array(
				'labels'          => array(
					'name'          => __( 'Enquiries', 'tarkey-store' ),
					'singular_name' => __( 'Enquiry', 'tarkey-store' ),
					'edit_item'     => __( 'Enquiry', 'tarkey-store' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 56,
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'page',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
		add_shortcode( 'tarkey_enquiry', 'tarkey_enquiry_form' );
	}
);

/**
 * Fields per form: key => label, type, required, autocomplete.
 */
function tarkey_enquiry_fields( $kind ) {
	$fields = array(
		'name'  => array( __( 'Your name', 'tarkey-store' ), 'text', true, 'name' ),
		'phone' => array( __( 'Mobile number', 'tarkey-store' ), 'tel', true, 'tel' ),
		'email' => array( __( 'Email', 'tarkey-store' ), 'email', false, 'email' ),
	);
	if ( 'wholesale' === $kind ) {
		$fields['shop']   = array( __( 'Shop or business name', 'tarkey-store' ), 'text', true, 'organization' );
		$fields['city']   = array( __( 'City', 'tarkey-store' ), 'text', true, 'address-level2' );
		$fields['pieces'] = array( __( 'How many pieces?', 'tarkey-store' ), 'number', true, 'off' );
	}
	$fields['message'] = array( 'wholesale' === $kind ? __( 'Styles and sizes you want', 'tarkey-store' ) : __( 'Your message', 'tarkey-store' ), 'textarea', 'wholesale' !== $kind, 'off' );
	return $fields;
}

/**
 * [tarkey_enquiry kind="wholesale|contact"]
 */
function tarkey_enquiry_form( $atts ) {
	$atts  = shortcode_atts( array( 'kind' => 'contact' ), $atts );
	$kind  = 'wholesale' === $atts['kind'] ? 'wholesale' : 'contact';
	$state = isset( $_GET['enquiry'] ) ? sanitize_key( $_GET['enquiry'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	echo '<div class="tk-enquiry" id="enquiry">';
	if ( 'sent' === $state ) {
		echo '<p class="tk-note is-good" role="status">' . esc_html__( 'Got it. We will call or message you on the number you gave.', 'tarkey-store' ) . '</p>';
	} elseif ( 'missing' === $state ) {
		echo '<p class="tk-note is-bad" role="alert">' . esc_html__( 'Not sent. Fill in every required field, with a 10-digit mobile number, and send again.', 'tarkey-store' ) . '</p>';
	} elseif ( 'wait' === $state ) {
		echo '<p class="tk-note is-bad" role="alert">' . esc_html__( 'Not sent. That is a lot of messages in one hour, please try again later or message us on WhatsApp.', 'tarkey-store' ) . '</p>';
	}
	?>
	<form class="tk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="tarkey_enquiry">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( (string) get_the_ID() ); ?>">
		<p class="tk-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<?php foreach ( tarkey_enquiry_fields( $kind ) as $key => $field ) : ?>
			<p class="tk-field tk-field-<?php echo esc_attr( $key ); ?>">
				<label for="tk-<?php echo esc_attr( $kind . '-' . $key ); ?>">
					<?php echo esc_html( $field[0] ); ?>
					<?php if ( ! $field[2] ) : ?>
						<span class="tk-optional"><?php esc_html_e( '(optional)', 'tarkey-store' ); ?></span>
					<?php endif; ?>
				</label>
				<?php if ( 'textarea' === $field[1] ) : ?>
					<textarea id="tk-<?php echo esc_attr( $kind . '-' . $key ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="4" maxlength="2000" <?php echo $field[2] ? 'required' : ''; ?>></textarea>
				<?php else : ?>
					<input id="tk-<?php echo esc_attr( $kind . '-' . $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" autocomplete="<?php echo esc_attr( $field[3] ); ?>" maxlength="120" <?php echo 'number' === $field[1] ? 'min="1" value="' . esc_attr( tarkey_option( 'moq' ) ) . '"' : ''; ?> <?php echo $field[2] ? 'required' : ''; ?>>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
		<button class="tk-btn" type="submit"><?php echo 'wholesale' === $kind ? esc_html__( 'Send wholesale enquiry', 'tarkey-store' ) : esc_html__( 'Send message', 'tarkey-store' ); ?></button>
	</form>
	<?php
	echo '</div>';
	return ob_get_clean();
}

/**
 * Save and email one enquiry. Public form on cacheable pages, so it relies on a honeypot and an hourly limit, not a nonce.
 */
function tarkey_handle_enquiry() {
	// phpcs:disable WordPress.Security.NonceVerification
	$kind = ( isset( $_POST['kind'] ) && 'wholesale' === $_POST['kind'] ) ? 'wholesale' : 'contact';
	$page = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 0;
	$back = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
	$done = static function ( $state ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'enquiry', $state, $back ) . '#enquiry' );
		exit;
	};
	if ( ! empty( $_POST['website'] ) ) {
		$done( 'sent' );
	}
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limit = 'tarkey_enq_' . md5( wp_salt() . $ip );
	$count = (int) get_transient( $limit );
	if ( $count >= 6 ) {
		$done( 'wait' );
	}
	$lines  = array();
	$values = array();
	foreach ( tarkey_enquiry_fields( $kind ) as $key => $field ) {
		$raw   = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$value = 'message' === $key ? mb_substr( sanitize_textarea_field( $raw ), 0, 2000 ) : mb_substr( sanitize_text_field( $raw ), 0, 120 );
		if ( 'email' === $key ) {
			$value = sanitize_email( $value );
		}
		if ( 'phone' === $key && strlen( preg_replace( '/\D/', '', $value ) ) < 10 ) {
			$value = '';
		}
		if ( $field[2] && '' === $value ) {
			$done( 'missing' );
		}
		$values[ $key ] = $value;
		if ( '' !== $value ) {
			$lines[] = $field[0] . ': ' . $value;
		}
	}
	// phpcs:enable
	set_transient( $limit, $count + 1, HOUR_IN_SECONDS );
	$title = ( 'wholesale' === $kind ? __( 'Wholesale', 'tarkey-store' ) : __( 'Message', 'tarkey-store' ) ) . ': ' . $values['name'];
	wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'tarkey_enquiry',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => implode( "\n", $lines ),
			)
		)
	);
	$to      = tarkey_option( 'enquiry_email' );
	$headers = $values['email'] ? array( 'Reply-To: ' . $values['email'] ) : array();
	wp_mail( $to ? $to : get_option( 'admin_email' ), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $title, implode( "\n", $lines ), $headers );
	$done( 'sent' );
}
add_action( 'admin_post_tarkey_enquiry', 'tarkey_handle_enquiry' );
add_action( 'admin_post_nopriv_tarkey_enquiry', 'tarkey_handle_enquiry' );
