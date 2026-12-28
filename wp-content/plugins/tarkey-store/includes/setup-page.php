<?php
/**
 * Dashboard page that builds the shop without command line access.
 *
 * It adds what is missing and brings the starter photos up to date. The client's own edits are never overwritten.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'woocommerce', __( 'Set up the Tarkey shop', 'tarkey-store' ), __( 'Tarkey setup', 'tarkey-store' ), 'manage_options', 'tarkey-setup', 'tarkey_setup_page' );
	},
	70
);

/**
 * Button, progress line and the small script that walks through the parts.
 */
function tarkey_setup_page() {
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Set up the Tarkey shop', 'tarkey-store' ); ?></h1>
		<p><?php esc_html_e( 'Adds the shop settings, categories, pages, menus and the starter catalogue. Anything that is already here stays as it is, except that the starter photos are brought up to date.', 'tarkey-store' ); ?></p>
		<p><button class="button button-primary" type="button" id="tarkey-setup" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tarkey_setup' ) ); ?>"><?php esc_html_e( 'Set up the shop', 'tarkey-store' ); ?></button></p>
		<p id="tarkey-setup-status" role="status"></p>
	</div>
	<script>
	document.getElementById('tarkey-setup').addEventListener('click', async function () {
		const button = this;
		const status = document.getElementById('tarkey-setup-status');
		const step = async (part, from) => {
			const body = new URLSearchParams({ action: 'tarkey_setup', nonce: button.dataset.nonce, part, from });
			const reply = await (await fetch(ajaxurl, { method: 'POST', body })).json();
			if (!reply.success) throw new Error(reply.data);
			status.textContent = reply.data.message;
			return reply.data.next;
		};
		button.disabled = true;
		try {
			let next = { part: 'settings', from: 0 };
			while (next) next = await step(next.part, next.from);
		} catch (problem) {
			status.textContent = problem.message;
		}
		button.disabled = false;
	});
	</script>
	<?php
}

add_action(
	'wp_ajax_tarkey_setup',
	static function () {
		check_ajax_referer( 'tarkey_setup', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'You need to be an administrator to do this.', 'tarkey-store' ), 403 );
		}
		require_once TARKEY_STORE_DIR . 'includes/class-tarkey-setup.php';
		$parts = array_merge( Tarkey_Setup::PARTS, array( 'finish' ) );
		$part  = isset( $_POST['part'] ) ? sanitize_key( $_POST['part'] ) : '';
		$from  = isset( $_POST['from'] ) ? absint( $_POST['from'] ) : 0;
		$place = array_search( $part, $parts, true );
		if ( false === $place ) {
			wp_send_json_error( __( 'Unknown step.', 'tarkey-store' ), 400 );
		}
		$setup = new Tarkey_Setup();
		$batch = 2;
		try {
			$left = $setup->run( $part, false, $from, in_array( $part, array( 'products', 'photos' ), true ) ? $batch : 0 );
		} catch ( RuntimeException $problem ) {
			wp_send_json_error( $problem->getMessage(), 500 );
		}
		if ( $left ) {
			wp_send_json_success(
				array(
					'message' => sprintf(
						/* translators: 1: number done, 2: total */
						'photos' === $part ? __( 'Updating photos: %1$d of %2$d', 'tarkey-store' ) : __( 'Adding products: %1$d of %2$d', 'tarkey-store' ),
						$setup->size( $part ) - $left,
						$setup->size( $part )
					),
					'next'    => array( 'part' => $part, 'from' => $from + $batch ),
				)
			);
		}
		$next = $parts[ $place + 1 ] ?? '';
		wp_send_json_success(
			array(
				'message' => $next ? __( 'Setting up', 'tarkey-store' ) : __( 'The shop is ready.', 'tarkey-store' ),
				'next'    => $next ? array( 'part' => $next, 'from' => 0 ) : null,
			)
		);
	}
);
