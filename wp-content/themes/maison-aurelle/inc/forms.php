<?php
/**
 * Newsletter and contact forms.
 *
 * - Newsletter: stores subscribers as a private "Subscribers" post type (exportable
 *   as CSV from the list screen) unless a third-party shortcode is configured.
 * - Contact: [maison_aurelle_contact] stores the enquiry (admin › Enquiries) and emails the site admin via wp_mail().
 *
 * Both use nonces, a honeypot field and a per-visitor rate limit.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the private subscriber post type.
 */
function maison_aurelle_register_subscribers(): void {
	register_post_type(
		'ma_subscriber',
		array(
			'labels'              => array(
				'name'          => __( 'Subscribers', 'maison-aurelle' ),
				'singular_name' => __( 'Subscriber', 'maison-aurelle' ),
				'menu_name'     => __( 'Subscribers', 'maison-aurelle' ),
				'all_items'     => __( 'Newsletter subscribers', 'maison-aurelle' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'users.php',
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);

	register_post_type(
		'ma_enquiry',
		array(
			'labels'              => array(
				'name'          => __( 'Enquiries', 'maison-aurelle' ),
				'singular_name' => __( 'Enquiry', 'maison-aurelle' ),
				'menu_name'     => __( 'Enquiries', 'maison-aurelle' ),
				'all_items'     => __( 'Client enquiries', 'maison-aurelle' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 58,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'title', 'editor' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'maison_aurelle_register_subscribers' );

/**
 * Simple per-visitor rate limiting.
 *
 * @param string $action Action name.
 * @param int    $limit  Allowed submissions per 10 minutes.
 */
function maison_aurelle_rate_limited( string $action, int $limit = 5 ): bool {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key   = 'ma_rl_' . $action . '_' . md5( $ip . wp_salt( 'nonce' ) );
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return true;
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	return false;
}

/**
 * Redirect back to the referring page with a status flag.
 *
 * @param string $param  Query arg.
 * @param string $status Status.
 * @param string $anchor Fragment.
 */
function maison_aurelle_form_redirect( string $param, string $status, string $anchor ): void {
	$back = wp_get_referer();
	$back = $back ? $back : home_url( '/' );
	$back = remove_query_arg( array( 'ma_newsletter', 'ma_contact' ), $back );
	wp_safe_redirect( add_query_arg( $param, $status, $back ) . '#' . $anchor );
	exit;
}

/**
 * Newsletter form markup.
 *
 * @param string $context Unique context id.
 */
function maison_aurelle_newsletter_form( string $context = 'footer' ): void {
	$shortcode = trim( (string) maison_aurelle_mod( 'newsletter_shortcode' ) );
	if ( $shortcode ) {
		echo do_shortcode( $shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode output.
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	$status = isset( $_GET['ma_newsletter'] ) ? sanitize_key( wp_unslash( $_GET['ma_newsletter'] ) ) : '';
	$id     = 'ma-nl-' . sanitize_html_class( $context );
	?>
	<form class="ma-newsletter-form" id="<?php echo esc_attr( $id ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="maison_aurelle_newsletter">
		<?php wp_nonce_field( 'maison_aurelle_newsletter', 'ma_nl_nonce', false ); ?>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email address', 'maison-aurelle' ); ?></label>
		<div class="ma-newsletter-form__row">
			<input id="<?php echo esc_attr( $id ); ?>-email" type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Your email address', 'maison-aurelle' ); ?>">
			<button type="submit" class="ma-btn ma-btn--dark"><?php esc_html_e( 'Subscribe', 'maison-aurelle' ); ?></button>
		</div>
		<div class="ma-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave empty', 'maison-aurelle' ); ?><input type="text" name="ma_website" tabindex="-1" autocomplete="off"></label></div>
		<p class="ma-newsletter-form__note">
			<?php
			$privacy = get_privacy_policy_url();
			if ( $privacy ) {
				printf(
					/* translators: %s: privacy policy link. */
					esc_html__( 'By subscribing you agree to our %s. Unsubscribe at any time.', 'maison-aurelle' ),
					'<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'privacy policy', 'maison-aurelle' ) . '</a>'
				);
			} else {
				esc_html_e( 'Unsubscribe at any time.', 'maison-aurelle' );
			}
			?>
		</p>
		<?php if ( $status && 'footer' === $context ) : ?>
			<p class="ma-form-status ma-form-status--<?php echo esc_attr( 'ok' === $status ? 'ok' : 'error' ); ?>" role="status">
				<?php
				echo esc_html(
					match ( $status ) {
						'ok'      => __( 'Thank you — you are now on the list.', 'maison-aurelle' ),
						'invalid' => __( 'Please enter a valid email address.', 'maison-aurelle' ),
						'limited' => __( 'Please wait a few minutes before trying again.', 'maison-aurelle' ),
						default   => __( 'We could not subscribe you just now. Please try again later.', 'maison-aurelle' ),
					}
				);
				?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}

/**
 * Handle newsletter submissions.
 */
function maison_aurelle_handle_newsletter(): void {
	if ( ! isset( $_POST['ma_nl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ma_nl_nonce'] ) ), 'maison_aurelle_newsletter' ) ) {
		maison_aurelle_form_redirect( 'ma_newsletter', 'error', 'ma-nl-footer' );
	}
	if ( ! empty( $_POST['ma_website'] ) ) {
		maison_aurelle_form_redirect( 'ma_newsletter', 'error', 'ma-nl-footer' );
	}
	if ( maison_aurelle_rate_limited( 'newsletter' ) ) {
		maison_aurelle_form_redirect( 'ma_newsletter', 'limited', 'ma-nl-footer' );
	}

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		maison_aurelle_form_redirect( 'ma_newsletter', 'invalid', 'ma-nl-footer' );
	}

	$existing = get_posts(
		array(
			'post_type'      => 'ma_subscriber',
			'post_status'    => 'private',
			'title'          => $email,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( ! $existing ) {
		wp_insert_post(
			array(
				'post_type'   => 'ma_subscriber',
				'post_status' => 'private',
				'post_title'  => $email,
			)
		);
		do_action( 'maison_aurelle_newsletter_subscribed', $email );
	}

	maison_aurelle_form_redirect( 'ma_newsletter', 'ok', 'ma-nl-footer' );
}
add_action( 'admin_post_nopriv_maison_aurelle_newsletter', 'maison_aurelle_handle_newsletter' );
add_action( 'admin_post_maison_aurelle_newsletter', 'maison_aurelle_handle_newsletter' );

/**
 * CSV export link on the subscribers screen.
 *
 * @param string $which Position.
 */
function maison_aurelle_subscribers_export_button( string $which ): void {
	$screen = get_current_screen();
	if ( 'top' !== $which || ! $screen || 'edit-ma_subscriber' !== $screen->id ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=maison_aurelle_export_subscribers' ), 'maison_aurelle_export' );
	echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'maison-aurelle' ) . '</a>';
}
add_action( 'manage_posts_extra_tablenav', 'maison_aurelle_subscribers_export_button' );

/**
 * Export subscribers as CSV.
 */
function maison_aurelle_export_subscribers(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to export subscribers.', 'maison-aurelle' ) );
	}
	check_admin_referer( 'maison_aurelle_export' );

	$ids = get_posts(
		array(
			'post_type'      => 'ma_subscriber',
			'post_status'    => 'private',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $out, array( 'email', 'subscribed' ) );
	foreach ( $ids as $id ) {
		fputcsv( $out, array( get_the_title( $id ), get_the_date( 'c', $id ) ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_post_maison_aurelle_export_subscribers', 'maison_aurelle_export_subscribers' );

/**
 * Contact form shortcode.
 *
 * @return string
 */
function maison_aurelle_contact_shortcode(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	$status = isset( $_GET['ma_contact'] ) ? sanitize_key( wp_unslash( $_GET['ma_contact'] ) ) : '';
	ob_start();
	?>
	<form class="ma-contact-form" id="ma-contact" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
		<?php if ( $status ) : ?>
			<p class="ma-form-status ma-form-status--<?php echo esc_attr( 'sent' === $status ? 'ok' : 'error' ); ?>" role="status" tabindex="-1">
				<?php
				echo esc_html(
					match ( $status ) {
						'sent'    => __( 'Thank you. A member of our client care team will reply within one working day.', 'maison-aurelle' ),
						'invalid' => __( 'Please complete your name, a valid email address and your message.', 'maison-aurelle' ),
						'limited' => __( 'You have sent several messages in a short time. Please try again in a few minutes.', 'maison-aurelle' ),
						default   => __( 'Your message could not be sent. Please email us directly.', 'maison-aurelle' ),
					}
				);
				?>
			</p>
		<?php endif; ?>
		<input type="hidden" name="action" value="maison_aurelle_contact">
		<?php wp_nonce_field( 'maison_aurelle_contact', 'ma_contact_nonce', false ); ?>
		<div class="ma-field-row">
			<p class="ma-field">
				<label for="ma-c-name"><?php esc_html_e( 'Name', 'maison-aurelle' ); ?> <span aria-hidden="true">*</span></label>
				<input id="ma-c-name" type="text" name="name" required autocomplete="name">
			</p>
			<p class="ma-field">
				<label for="ma-c-email"><?php esc_html_e( 'Email', 'maison-aurelle' ); ?> <span aria-hidden="true">*</span></label>
				<input id="ma-c-email" type="email" name="email" required autocomplete="email">
			</p>
		</div>
		<div class="ma-field-row">
			<p class="ma-field">
				<label for="ma-c-phone"><?php esc_html_e( 'Telephone', 'maison-aurelle' ); ?></label>
				<input id="ma-c-phone" type="tel" name="phone" autocomplete="tel">
			</p>
			<p class="ma-field">
				<label for="ma-c-topic"><?php esc_html_e( 'How can we help?', 'maison-aurelle' ); ?></label>
				<select id="ma-c-topic" name="topic">
					<?php foreach ( maison_aurelle_contact_topics() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		</div>
		<p class="ma-field">
			<label for="ma-c-message"><?php esc_html_e( 'Message', 'maison-aurelle' ); ?> <span aria-hidden="true">*</span></label>
			<textarea id="ma-c-message" name="message" rows="6" required></textarea>
		</p>
		<div class="ma-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave empty', 'maison-aurelle' ); ?><input type="text" name="ma_website" tabindex="-1" autocomplete="off"></label></div>
		<button type="submit" class="ma-btn ma-btn--dark"><?php esc_html_e( 'Send message', 'maison-aurelle' ); ?></button>
	</form>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'maison_aurelle_contact', 'maison_aurelle_contact_shortcode' );

/**
 * Contact topics.
 *
 * @return array<string,string>
 */
function maison_aurelle_contact_topics(): array {
	return array(
		'appointment' => __( 'Book a private appointment', 'maison-aurelle' ),
		'bespoke'     => __( 'Bespoke & engagement commissions', 'maison-aurelle' ),
		'order'       => __( 'An existing order', 'maison-aurelle' ),
		'care'        => __( 'Aftercare, resizing & repairs', 'maison-aurelle' ),
		'other'       => __( 'Something else', 'maison-aurelle' ),
	);
}

/**
 * Handle contact form submissions.
 */
function maison_aurelle_handle_contact(): void {
	if ( ! isset( $_POST['ma_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ma_contact_nonce'] ) ), 'maison_aurelle_contact' ) ) {
		maison_aurelle_form_redirect( 'ma_contact', 'error', 'ma-contact' );
	}
	if ( ! empty( $_POST['ma_website'] ) ) {
		maison_aurelle_form_redirect( 'ma_contact', 'error', 'ma-contact' );
	}
	if ( maison_aurelle_rate_limited( 'contact', 3 ) ) {
		maison_aurelle_form_redirect( 'ma_contact', 'limited', 'ma-contact' );
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$topic   = isset( $_POST['topic'] ) ? sanitize_key( wp_unslash( $_POST['topic'] ) ) : 'other';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$topics  = maison_aurelle_contact_topics();

	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		maison_aurelle_form_redirect( 'ma_contact', 'invalid', 'ma-contact' );
	}

	$to      = (string) apply_filters( 'maison_aurelle_contact_recipient', get_option( 'admin_email' ) );
	$subject = sprintf( '[%1$s] %2$s — %3$s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $topics[ $topic ] ?? $topics['other'], $name );
	$body    = implode(
		"\n",
		array(
			'Name: ' . $name,
			'Email: ' . $email,
			'Telephone: ' . $phone,
			'Topic: ' . ( $topics[ $topic ] ?? $topics['other'] ),
			'',
			$message,
		)
	);
	// Every enquiry is kept in the admin (Enquiries), so nothing is lost if email delivery fails.
	$stored = wp_insert_post(
		array(
			'post_type'    => 'ma_enquiry',
			'post_status'  => 'private',
			'post_title'   => $subject,
			'post_content' => $body,
			'meta_input'   => array(
				'_ma_email' => $email,
				'_ma_topic' => $topic,
			),
		),
		true
	);
	$sent = wp_mail( $to, $subject, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );

	maison_aurelle_form_redirect( 'ma_contact', ( $sent || ! is_wp_error( $stored ) ) ? 'sent' : 'error', 'ma-contact' );
}
add_action( 'admin_post_nopriv_maison_aurelle_contact', 'maison_aurelle_handle_contact' );
add_action( 'admin_post_maison_aurelle_contact', 'maison_aurelle_handle_contact' );
