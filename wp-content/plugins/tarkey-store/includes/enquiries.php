<?php
/**
 * Contact messages, and the parts every shop form shares: fields, hourly limit, saving in wp-admin and emailing.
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
 * One labelled field. $field is label, type, required, autocomplete.
 */
function tarkey_form_field( $name, $field, $value = '' ) {
	$id = 'tk-' . sanitize_html_class( str_replace( 'tk_', '', $name ) );
	?>
	<p class="tk-field<?php echo 'textarea' === $field[1] ? ' tk-field-message' : ''; ?>">
		<label for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $field[0] ); ?>
			<?php if ( ! $field[2] ) : ?>
				<span class="tk-optional"><?php esc_html_e( '(optional)', 'tarkey-store' ); ?></span>
			<?php endif; ?>
		</label>
		<?php if ( 'textarea' === $field[1] ) : ?>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3" maxlength="2000" <?php echo $field[2] ? 'required' : ''; ?>><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
			<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" value="<?php echo esc_attr( $value ); ?>" autocomplete="<?php echo esc_attr( $field[3] ); ?>" maxlength="120" <?php echo $field[2] ? 'required' : ''; ?>>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * A field only robots fill in.
 */
function tarkey_form_trap() {
	echo '<p class="tk-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
}

/**
 * Posted values for a set of fields, cleaned. A value that cannot be right comes back empty.
 */
function tarkey_form_values( $fields, $prefix = '' ) {
	$values = array();
	foreach ( $fields as $key => $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$raw   = isset( $_POST[ $prefix . $key ] ) && is_string( $_POST[ $prefix . $key ] ) ? wp_unslash( $_POST[ $prefix . $key ] ) : '';
		$value = 'textarea' === $field[1] ? mb_substr( sanitize_textarea_field( $raw ), 0, 2000 ) : mb_substr( sanitize_text_field( $raw ), 0, 120 );
		if ( 'email' === $field[1] ) {
			$value = sanitize_email( $value );
		}
		if ( 'tel' === $field[1] && strlen( preg_replace( '/\D/', '', $value ) ) < 10 ) {
			$value = '';
		}
		$values[ $key ] = $value;
	}
	return $values;
}

/**
 * Whether every required field has a value.
 */
function tarkey_form_complete( $fields, $values ) {
	foreach ( $fields as $key => $field ) {
		if ( $field[2] && '' === $values[ $key ] ) {
			return false;
		}
	}
	return true;
}

/**
 * Filled-in fields as "Label: value" lines.
 */
function tarkey_form_lines( $fields, $values ) {
	$lines = array();
	foreach ( $fields as $key => $field ) {
		if ( '' !== $values[ $key ] ) {
			$lines[] = $field[0] . ': ' . $values[ $key ];
		}
	}
	return $lines;
}

/**
 * How often this visitor has done something in the past hour. Pass true to add one.
 */
function tarkey_hourly_count( $what, $add = false ) {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'tarkey_' . $what . '_' . md5( wp_salt() . $ip );
	$count = (int) get_transient( $key );
	if ( $add ) {
		set_transient( $key, ++$count, HOUR_IN_SECONDS );
	}
	return $count;
}

/**
 * Keep an enquiry in wp-admin and email it to the shop.
 *
 * @return int Enquiry number, 0 when it could not be saved.
 */
function tarkey_save_enquiry( $title, $lines, $reply_to = '', $meta = array() ) {
	$body = implode( "\n", $lines );
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'tarkey_enquiry',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => $body,
				'meta_input'   => $meta,
			)
		)
	);
	$to   = tarkey_option( 'enquiry_email' );
	wp_mail( $to ? $to : get_option( 'admin_email' ), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $title, $body, $reply_to ? array( 'Reply-To: ' . $reply_to ) : array() );
	return (int) $id;
}

/**
 * Address that shows one saved enquiry back to the person who sent it.
 */
function tarkey_receipt_url( $page_id, $enquiry_id ) {
	return add_query_arg( array( 'tk_sent' => $enquiry_id, 'tk_key' => substr( wp_hash( 'enquiry' . $enquiry_id ), 0, 16 ) ), get_permalink( $page_id ) );
}

/**
 * The enquiry named in the address, when its key fits. Returns its number and saved details.
 */
function tarkey_receipt( $kind ) {
	// phpcs:disable WordPress.Security.NonceVerification
	$id  = isset( $_GET['tk_sent'] ) ? absint( $_GET['tk_sent'] ) : 0;
	$key = isset( $_GET['tk_key'] ) && is_string( $_GET['tk_key'] ) ? sanitize_key( $_GET['tk_key'] ) : '';
	// phpcs:enable
	if ( ! $id || ! hash_equals( substr( wp_hash( 'enquiry' . $id ), 0, 16 ), $key ) || 'tarkey_enquiry' !== get_post_type( $id ) ) {
		return null;
	}
	$saved = get_post_meta( $id, '_tarkey_' . $kind, true );
	return is_array( $saved ) ? array( 'id' => $id ) + $saved : null;
}

/**
 * What went wrong with a form that was just posted, kept until the page prints it.
 */
function tarkey_form_problem( $form, $message = null ) {
	static $problems = array();
	if ( null !== $message ) {
		$problems[ $form ] = $message;
	}
	return $problems[ $form ] ?? '';
}

/**
 * Print a notice above a form.
 */
function tarkey_form_note( $message, $good = false ) {
	if ( $message ) {
		printf( '<p class="tk-note %s" role="%s">%s</p>', $good ? 'is-good' : 'is-bad', $good ? 'status' : 'alert', esc_html( $message ) );
	}
}

/**
 * Contact form fields.
 */
function tarkey_contact_fields() {
	return array(
		'name'    => array( __( 'Your name', 'tarkey-store' ), 'text', true, 'name' ),
		'phone'   => array( __( 'Mobile number', 'tarkey-store' ), 'tel', true, 'tel' ),
		'email'   => array( __( 'Email', 'tarkey-store' ), 'email', false, 'email' ),
		'message' => array( __( 'Your message', 'tarkey-store' ), 'textarea', true, 'off' ),
	);
}

/**
 * [tarkey_enquiry kind="wholesale|contact"]. Wholesale shows the order sheet.
 */
function tarkey_enquiry_form( $atts ) {
	$atts = shortcode_atts( array( 'kind' => 'contact' ), $atts );
	if ( 'wholesale' === $atts['kind'] && function_exists( 'tarkey_order_sheet' ) ) {
		return tarkey_order_sheet();
	}
	$state = isset( $_GET['enquiry'] ) ? sanitize_key( $_GET['enquiry'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	echo '<div class="tk-enquiry" id="enquiry">';
	if ( 'sent' === $state ) {
		tarkey_form_note( __( 'Got it. We will call or message you on the number you gave.', 'tarkey-store' ), true );
	} elseif ( 'missing' === $state ) {
		tarkey_form_note( __( 'Not sent. Fill in every required field, with a 10-digit mobile number, and send again.', 'tarkey-store' ) );
	} elseif ( 'wait' === $state ) {
		tarkey_form_note( tarkey_wait_message() );
	}
	?>
	<form class="tk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="tarkey_enquiry">
		<input type="hidden" name="page" value="<?php echo esc_attr( (string) get_the_ID() ); ?>">
		<?php
		tarkey_form_trap();
		foreach ( tarkey_contact_fields() as $key => $field ) {
			tarkey_form_field( $key, $field );
		}
		?>
		<button class="tk-btn" type="submit"><?php esc_html_e( 'Send message', 'tarkey-store' ); ?></button>
	</form>
	<?php
	echo '</div>';
	return ob_get_clean();
}

/**
 * Shown when someone has sent too much in one hour.
 */
function tarkey_wait_message() {
	return __( 'Not sent. That is a lot of messages in one hour, please try again later or message us on WhatsApp.', 'tarkey-store' );
}

/**
 * Save and email one message. Public form on cacheable pages, so it relies on a trap field and an hourly limit, not a nonce.
 */
function tarkey_handle_enquiry() {
	// phpcs:disable WordPress.Security.NonceVerification
	$page = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 0;
	$back = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
	$done = static function ( $state ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'enquiry', $state, $back ) . '#enquiry' );
		exit;
	};
	if ( ! empty( $_POST['website'] ) ) {
		$done( 'sent' );
	}
	// phpcs:enable
	if ( tarkey_hourly_count( 'enq' ) >= 6 ) {
		$done( 'wait' );
	}
	$fields = tarkey_contact_fields();
	$values = tarkey_form_values( $fields );
	if ( ! tarkey_form_complete( $fields, $values ) ) {
		$done( 'missing' );
	}
	tarkey_hourly_count( 'enq', true );
	tarkey_save_enquiry( __( 'Message', 'tarkey-store' ) . ': ' . $values['name'], tarkey_form_lines( $fields, $values ), $values['email'] );
	$done( 'sent' );
}
add_action( 'admin_post_tarkey_enquiry', 'tarkey_handle_enquiry' );
add_action( 'admin_post_nopriv_tarkey_enquiry', 'tarkey_handle_enquiry' );
