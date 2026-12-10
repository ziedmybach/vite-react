<?php
/**
 * Admin: settings page, test sending, WhatsApp box on the order screen.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_commandly_test', array( __CLASS__, 'handle_test' ) );
		if ( self::has_wc() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ), 30 );
		}
		add_filter( 'option_page_capability_commandly', array( __CLASS__, 'cap' ) );
	}

	public static function has_wc() {
		return class_exists( 'WooCommerce' );
	}

	public static function cap() {
		return self::has_wc() ? 'manage_woocommerce' : 'manage_options';
	}

	public static function menu() {
		add_menu_page( __( 'WhatsApp notifications', 'commandly' ), 'Commandly', self::cap(), 'commandly', array( __CLASS__, 'page' ), 'dashicons-whatsapp', 56 );
	}

	public static function register() {
		register_setting( 'commandly', COMMANDLY_OPTION, array( 'sanitize_callback' => array( 'Commandly_Settings', 'sanitize' ) ) );
	}

	protected static function name( $k ) {
		return COMMANDLY_OPTION . '[' . $k . ']';
	}

	protected static function checkbox( $key, $label, $s ) {
		printf(
			'<label><input type="checkbox" name="%1$s" value="yes" %2$s> %3$s</label>',
			esc_attr( self::name( $key ) ),
			checked( $s[ $key ], 'yes', false ),
			esc_html( $label )
		);
	}

	protected static function text( $key, $s, $class = 'regular-text', $placeholder = '' ) {
		printf(
			'<input id="commandly-%1$s" class="%2$s" type="text" name="%3$s" value="%4$s" placeholder="%5$s">',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( $s[ $key ] ),
			esc_attr( $placeholder )
		);
	}

	protected static function secret( $key, $s ) {
		printf(
			'<input class="regular-text" type="password" autocomplete="new-password" name="%1$s" value="" placeholder="%2$s">',
			esc_attr( self::name( $key ) ),
			esc_attr( $s[ $key ] ? __( '•••••••• saved (leave empty to keep)', 'commandly' ) : '' )
		);
		if ( $s[ $key ] ) {
			printf( ' <label><input type="checkbox" name="%1$s" value="1"> %2$s</label>', esc_attr( self::name( $key . '_clear' ) ), esc_html__( 'delete', 'commandly' ) );
		}
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$s        = Commandly_Settings::all();
		$wc       = self::has_wc();
		$statuses = $wc ? wc_get_order_statuses() : array();
		$notice   = get_transient( 'commandly_test_' . get_current_user_id() );
		delete_transient( 'commandly_test_' . get_current_user_id() );
		$vars = '{order_number} {first_name} {full_name} {phone} {email} {address} {items} {subtotal} {total} {payment_method} {shipping_method} {note} {order_url} {admin_url} {site_name} {shop_phone} {order_date}';
		?>
		<div class="wrap commandly">
			<h1><?php esc_html_e( 'Commandly – WhatsApp order notifications', 'commandly' ); ?></h1>
			<p><?php esc_html_e( 'Get every WooCommerce order and every contact form message on WhatsApp, instantly.', 'commandly' ); ?></p>

			<?php if ( $notice ) : ?>
				<div class="notice <?php echo esc_attr( $notice['ok'] ? 'notice-success' : 'notice-error' ); ?>"><p><?php echo nl2br( esc_html( $notice['message'] ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'commandly' ); ?>

				<h2><?php esc_html_e( 'General', 'commandly' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Enable', 'commandly' ); ?></th><td><?php self::checkbox( 'enabled', __( 'Enable WhatsApp notifications', 'commandly' ), $s ); ?></td></tr>
					<tr><th><label for="commandly-vendor_phones"><?php esc_html_e( 'Store owner WhatsApp number(s)', 'commandly' ); ?></label></th><td><?php self::text( 'vendor_phones', $s, 'regular-text', '+33 6 12 34 56 78' ); ?><p class="description"><?php esc_html_e( 'One or more numbers separated by commas. International format recommended (+33…).', 'commandly' ); ?></p></td></tr>
					<tr><th><label for="commandly-country_code"><?php esc_html_e( 'Default country calling code', 'commandly' ); ?></label></th><td><?php self::text( 'country_code', $s, 'small-text' ); ?> <span class="description"><?php esc_html_e( 'Used for local numbers, e.g. 33 for France, 216 for Tunisia.', 'commandly' ); ?></span></td></tr>
					<tr><th><label for="commandly-shop_phone"><?php esc_html_e( 'Store phone shown to customers', 'commandly' ); ?></label></th><td><?php self::text( 'shop_phone', $s ); ?><p class="description"><?php esc_html_e( 'Available in messages with {shop_phone}.', 'commandly' ); ?></p></td></tr>
					<?php if ( $wc ) : ?>
					<tr><th><?php esc_html_e( 'Send when the order becomes', 'commandly' ); ?></th><td>
						<?php
						foreach ( $statuses as $key => $label ) :
							$k = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
							?>
							<label style="display:inline-block;margin-right:14px"><input type="checkbox" name="<?php echo esc_attr( self::name( 'send_statuses' ) ); ?>[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['send_statuses'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Recommended: Processing and On hold. Each order is sent only once.', 'commandly' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Recipients', 'commandly' ); ?></th><td>
						<?php self::checkbox( 'notify_vendor', __( 'Store owner: new order', 'commandly' ), $s ); ?><br>
						<?php self::checkbox( 'notify_customer', __( 'Customer: order confirmation', 'commandly' ), $s ); ?><br>
						<?php self::checkbox( 'notify_completed', __( 'Customer: "on its way" when the order is Completed', 'commandly' ), $s ); ?><br>
						<?php self::checkbox( 'thankyou_button', __( '"Send my order on WhatsApp" button on the order received page (no API needed)', 'commandly' ), $s ); ?>
					</td></tr>
					<?php else : ?>
					<tr><th>WooCommerce</th><td><p class="description"><?php esc_html_e( 'WooCommerce is not active: order notifications are hidden. Contact form notifications work without it.', 'commandly' ); ?></p></td></tr>
					<?php endif; ?>
				</table>

				<h2><?php esc_html_e( 'Contact forms', 'commandly' ); ?></h2>
				<?php $detected = Commandly_Forms::detected(); ?>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Form notifications', 'commandly' ); ?></th><td>
						<?php self::checkbox( 'forms_enabled', __( 'Send every contact form submission to the owner on WhatsApp', 'commandly' ), $s ); ?>
						<p class="description"><?php echo esc_html( $detected ? sprintf( /* translators: %s: list of form plugins. */ __( 'Detected on this site: %s.', 'commandly' ), implode( ', ', $detected ) ) : __( 'No supported form plugin detected yet. Supported: Contact Form 7, WPForms, Elementor Pro, Gravity Forms, Fluent Forms, Ninja Forms.', 'commandly' ) ); ?></p>
					</td></tr>
					<tr><th><label for="commandly-forms_exclude"><?php esc_html_e( 'Ignore these forms', 'commandly' ); ?></label></th><td><?php self::text( 'forms_exclude', $s, 'regular-text', __( 'Newsletter, Login', 'commandly' ) ); ?><p class="description"><?php esc_html_e( 'Form titles separated by commas.', 'commandly' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Automatic sending', 'commandly' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Provider', 'commandly' ); ?></th><td>
						<?php
						foreach ( array(
							'none'      => __( 'None: click-to-chat links only (customer button + WhatsApp box on each order)', 'commandly' ),
							'cloud'     => __( 'WhatsApp Cloud API (Meta, official): store owner + customers', 'commandly' ),
							'callmebot' => __( 'CallMeBot (free): store owner only', 'commandly' ),
						) as $value => $label ) :
							?>
							<label><input type="radio" name="<?php echo esc_attr( self::name( 'provider' ) ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $s['provider'], $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
						<?php endforeach; ?>
					</td></tr>
				</table>

				<h3><?php esc_html_e( 'WhatsApp Cloud API', 'commandly' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Meta for Developers > your app > WhatsApp > API setup: copy a permanent access token (system user) and the phone number ID. To message a customer who has not written to you in the last 24 hours, Meta requires an approved message template. Parameters sent: {{1}} first name, {{2}} order number, {{3}} total, {{4}} items, {{5}} address.', 'commandly' ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Access token', 'commandly' ); ?></th><td><?php self::secret( 'cloud_token', $s ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Phone number ID', 'commandly' ); ?></th><td><?php self::text( 'cloud_phone_id', $s ); ?></td></tr>
					<tr><th><?php esc_html_e( 'API version', 'commandly' ); ?></th><td><?php self::text( 'cloud_api_version', $s, 'small-text' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Customer confirmation template', 'commandly' ); ?></th><td><?php self::text( 'cloud_tpl_customer', $s, 'regular-text', 'order_confirmation' ); ?></td></tr>
					<tr><th><?php esc_html_e( '"On its way" template', 'commandly' ); ?></th><td><?php self::text( 'cloud_tpl_completed', $s, 'regular-text', 'order_shipped' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Store owner template', 'commandly' ); ?></th><td><?php self::text( 'cloud_tpl_vendor', $s ); ?><p class="description"><?php esc_html_e( 'Optional. Leave empty to send the full text message below (works if the owner wrote to the store number in the last 24 hours).', 'commandly' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Contact form template', 'commandly' ); ?></th><td><?php self::text( 'cloud_tpl_form', $s ); ?><p class="description"><?php esc_html_e( 'Optional. Parameters: {{1}} form name, {{2}} fields on one line.', 'commandly' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Template language', 'commandly' ); ?></th><td><?php self::text( 'cloud_tpl_lang', $s, 'small-text' ); ?></td></tr>
				</table>

				<h3><?php esc_html_e( 'CallMeBot (store owner)', 'commandly' ); ?></h3>
				<p class="description"><?php esc_html_e( 'From the owner\'s WhatsApp, send "I allow callmebot to send me messages" to +34 644 66 32 62 to receive an API key. The key is tied to one number: put it first in the store owner numbers.', 'commandly' ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'CallMeBot API key', 'commandly' ); ?></th><td><?php self::secret( 'callmebot_apikey', $s ); ?></td></tr>
				</table>

				<h2><?php esc_html_e( 'Messages', 'commandly' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Order placeholders:', 'commandly' ); ?> <code><?php echo esc_html( $vars ); ?></code></p>
				<p class="description"><?php esc_html_e( 'Form placeholders:', 'commandly' ); ?> <code>{form_name} {fields} {page_url} {reply_link} {visitor_phone} {visitor_email} {date} {site_name}</code>. <?php esc_html_e( 'WhatsApp formatting: *bold*, _italic_.', 'commandly' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					$messages = array( 'msg_form' => __( 'Contact form message (owner)', 'commandly' ) );
					if ( $wc ) {
						$messages = array(
							'msg_vendor'    => __( 'Message to the store owner', 'commandly' ),
							'msg_customer'  => __( 'Customer confirmation', 'commandly' ),
							'msg_completed' => __( 'Order on its way (customer)', 'commandly' ),
							'msg_thankyou'  => __( 'Prefilled message of the customer button', 'commandly' ),
						) + $messages;
					}
					foreach ( $messages as $k => $label ) :
						?>
						<tr><th><?php echo esc_html( $label ); ?></th><td><textarea class="large-text code" rows="9" name="<?php echo esc_attr( self::name( $k ) ); ?>"><?php echo esc_textarea( $s[ $k ] ); ?></textarea></td></tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( __( 'Save settings', 'commandly' ) ); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Test', 'commandly' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="commandly_test">
				<?php wp_nonce_field( 'commandly_test' ); ?>
				<p>
					<label><input type="radio" name="test_type" value="form" <?php checked( ! $wc ); ?>> <?php esc_html_e( 'Sample contact form message', 'commandly' ); ?></label>
					<?php if ( $wc ) : ?><label style="margin-left:12px"><input type="radio" name="test_type" value="order" checked> <?php esc_html_e( 'Order message', 'commandly' ); ?></label><?php endif; ?>
				</p>
				<p>
					<?php if ( $wc ) : ?><label><?php esc_html_e( 'Order ID:', 'commandly' ); ?> <input type="number" name="order_id" class="small-text" placeholder="<?php esc_attr_e( 'latest', 'commandly' ); ?>"></label><?php endif; ?>
					<label style="margin-left:12px"><?php esc_html_e( 'Send to:', 'commandly' ); ?> <input type="text" name="test_phone" class="regular-text" placeholder="<?php esc_attr_e( 'store owner number by default', 'commandly' ); ?>"></label>
				</p>
				<p class="description"><?php esc_html_e( 'Sends the store owner message of the chosen order (or the latest one) through the selected provider. With the "None" provider it only shows a preview and the wa.me link.', 'commandly' ); ?></p>
				<?php submit_button( __( 'Send a test message', 'commandly' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	public static function handle_test() {
		if ( ! current_user_can( self::cap() ) || ! check_admin_referer( 'commandly_test' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'commandly' ) );
		}
		$type = isset( $_POST['test_type'] ) ? sanitize_key( wp_unslash( $_POST['test_type'] ) ) : 'form';
		if ( 'order' !== $type || ! self::has_wc() ) {
			self::handle_form_test();
			return;
		}
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! $order_id ) {
			$ids      = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids', 'type' => 'shop_order' ) );
			$order_id = $ids ? (int) $ids[0] : 0;
		}
		$order = $order_id ? wc_get_order( $order_id ) : false;
		$phone = Commandly_Settings::normalize_phone( isset( $_POST['test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['test_phone'] ) ) : '' );
		if ( ! $phone ) {
			$v     = Commandly_Settings::vendor_phones();
			$phone = $v ? $v[0] : '';
		}
		if ( ! $order ) {
			$res = array( 'ok' => false, 'message' => __( 'No order found for the test.', 'commandly' ) );
		} else {
			$text = Commandly_Message::render( Commandly_Settings::get( 'msg_vendor' ), $order );
			if ( 'none' === Commandly_Settings::get( 'provider' ) ) {
				$res = array(
					'ok'      => true,
					'message' => __( 'Preview (no sending provider configured):', 'commandly' ) . "\n\n" . $text . "\n\n" . 'wa.me: ' . ( $phone ? Commandly_Message::wa_link( $phone, $text ) : __( '(store owner number missing)', 'commandly' ) ),
				);
			} else {
				$res            = Commandly_Sender::send( $phone, '[TEST] ' . $text, Commandly_Settings::get( 'cloud_tpl_vendor' ), Commandly_Message::template_params( $order ), 'vendor' );
				$res['message'] = sprintf( /* translators: 1: order number, 2: phone number. */ __( 'Test with order #%1$s to +%2$s:', 'commandly' ), $order->get_order_number(), $phone ) . ' ' . $res['message'];
			}
		}
		set_transient( 'commandly_test_' . get_current_user_id(), $res, 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=commandly' ) );
		exit;
	}

	protected static function handle_form_test() {
		$phone = Commandly_Settings::normalize_phone( isset( $_POST['test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['test_phone'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_test().
		if ( ! $phone ) {
			$v     = Commandly_Settings::vendor_phones();
			$phone = $v ? $v[0] : '';
		}
		$payload = array(
			'form'   => __( 'Contact form (test)', 'commandly' ),
			'fields' => array(
				__( 'Name', 'commandly' )    => 'Sarah Martin',
				__( 'Phone', 'commandly' )   => '+33 6 12 34 56 78',
				__( 'Email', 'commandly' )   => 'sarah@example.com',
				__( 'Message', 'commandly' ) => __( 'Hello, I would like a quote.', 'commandly' ),
			),
			'url'    => home_url( '/contact/' ),
			'date'   => current_time( 'mysql' ),
		);
		$text = Commandly_Message::fill( Commandly_Settings::get( 'msg_form' ), Commandly_Forms::vars( $payload ) );
		if ( 'none' === Commandly_Settings::get( 'provider' ) ) {
			$res = array( 'ok' => true, 'message' => __( 'Preview (no sending provider configured):', 'commandly' ) . "\n\n" . $text );
		} else {
			$vars = Commandly_Forms::vars( $payload );
			$res  = Commandly_Sender::send( $phone, '[TEST] ' . $text, Commandly_Settings::get( 'cloud_tpl_form' ), array( $vars['{form_name}'], $vars['{fields_inline}'] ), 'vendor' );
			$res['message'] = '+' . $phone . ': ' . $res['message'];
		}
		set_transient( 'commandly_test_' . get_current_user_id(), $res, 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=commandly' ) );
		exit;
	}

	public static function meta_box() {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'commandly-box', 'WhatsApp', array( __CLASS__, 'render_box' ), $screen, 'side', 'high' );
		}
	}

	public static function render_box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		$phone = Commandly_Orders::customer_phone( $order );
		$sent  = $order->get_meta( Commandly_Orders::META_SENT );
		if ( $phone ) {
			$confirm = Commandly_Message::render( Commandly_Settings::get( 'msg_customer' ), $order );
			$route   = Commandly_Message::render( Commandly_Settings::get( 'msg_completed' ), $order );
			echo '<p><a class="button" style="width:100%;text-align:center;margin-bottom:6px" target="_blank" rel="noopener" href="' . esc_url( Commandly_Message::wa_link( $phone, $confirm ) ) . '">💬 ' . esc_html__( 'Confirm to customer', 'commandly' ) . '</a>';
			echo '<a class="button" style="width:100%;text-align:center" target="_blank" rel="noopener" href="' . esc_url( Commandly_Message::wa_link( $phone, $route ) ) . '">🚚 ' . esc_html__( '"On its way" message', 'commandly' ) . '</a></p>';
			echo '<p class="description">' . esc_html__( 'Customer:', 'commandly' ) . ' +' . esc_html( $phone ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'No valid phone number for this customer.', 'commandly' ) . '</p>';
		}
		if ( $sent ) {
			if ( 'failed' === $sent ) {
				$state = __( 'failed (see order notes)', 'commandly' );
			} elseif ( 'queued' === $sent ) {
				$state = __( 'queued', 'commandly' );
			} else {
				/* translators: %s: date. */
				$state = sprintf( __( 'sent on %s', 'commandly' ), $sent );
			}
			echo '<p class="description">' . esc_html__( 'Automatic sending:', 'commandly' ) . ' ' . esc_html( $state ) . '</p>';
		}
		echo '<p class="description">' . esc_html__( 'Resend: Order actions > "Send order on WhatsApp".', 'commandly' ) . '</p>';
	}
}
