<?php
/**
 * Order triggers: automatic sending, thank-you page button, manual action.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Orders {

	const META_SENT      = '_commandly_sent';
	const META_COMPLETED = '_commandly_completed_sent';

	public static function init() {
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
		add_action( COMMANDLY_ASYNC_HOOK, array( __CLASS__, 'run_async' ), 10, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'thankyou_button' ), 5 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ) );
		add_action( 'woocommerce_order_action_commandly_resend', array( __CLASS__, 'action_resend' ) );
	}

	/**
	 * Paid/confirmed order -> send once; completed order -> "on its way".
	 */
	public static function on_status_changed( $order_id, $from, $to, $order ) {
		if ( ! Commandly_Settings::is_on( 'enabled' ) || 'none' === Commandly_Settings::get( 'provider' ) ) {
			return;
		}
		if ( in_array( $to, (array) Commandly_Settings::get( 'send_statuses' ), true ) && ! $order->get_meta( self::META_SENT ) ) {
			$order->update_meta_data( self::META_SENT, 'queued' );
			$order->save_meta_data();
			self::queue( $order_id, 'new' );
		}
		if ( 'completed' === $to && Commandly_Settings::is_on( 'notify_completed' ) && ! $order->get_meta( self::META_COMPLETED ) ) {
			$order->update_meta_data( self::META_COMPLETED, 'queued' );
			$order->save_meta_data();
			self::queue( $order_id, 'completed' );
		}
	}

	/**
	 * Background sending (Action Scheduler) so checkout is not slowed down.
	 */
	protected static function queue( $order_id, $type ) {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( COMMANDLY_ASYNC_HOOK, array( 'order_id' => (int) $order_id, 'type' => $type ), 'commandly' );
		} else {
			self::run_async( $order_id, $type );
		}
	}

	public static function run_async( $order_id, $type = 'new' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		if ( 'completed' === $type ) {
			self::send_completed( $order );
		} else {
			self::send_new_order( $order );
		}
	}

	/**
	 * Sends the new order to the store owner(s) and the customer.
	 *
	 * @param WC_Order $order Order.
	 * @return array Results.
	 */
	public static function send_new_order( $order ) {
		$results = array();
		$params  = Commandly_Message::template_params( $order );

		if ( Commandly_Settings::is_on( 'notify_vendor' ) ) {
			$text = Commandly_Message::render( Commandly_Settings::get( 'msg_vendor' ), $order );
			$vendors = Commandly_Settings::vendor_phones();
			if ( 'callmebot' === Commandly_Settings::get( 'provider' ) ) {
				$vendors = array_slice( $vendors, 0, 1 ); // A CallMeBot key is tied to a single number.
			}
			if ( ! $vendors ) {
				$results[] = array( 'ok' => false, 'message' => __( 'Store owner: no WhatsApp number configured.', 'commandly' ) );
			}
			foreach ( $vendors as $phone ) {
				$r         = Commandly_Sender::send( $phone, $text, Commandly_Settings::get( 'cloud_tpl_vendor' ), $params, 'vendor' );
				$r['message'] = __( 'Store owner', 'commandly' ) . ' +' . $phone . ': ' . $r['message'];
				$results[] = $r;
			}
		}

		if ( Commandly_Settings::is_on( 'notify_customer' ) ) {
			$phone = self::customer_phone( $order );
			$text  = Commandly_Message::render( Commandly_Settings::get( 'msg_customer' ), $order );
			$r     = Commandly_Sender::send( $phone, $text, Commandly_Settings::get( 'cloud_tpl_customer' ), $params, 'customer' );
			$r['message'] = __( 'Customer', 'commandly' ) . ' ' . ( $phone ? '+' . $phone : __( '(no number)', 'commandly' ) ) . ': ' . $r['message'];
			$results[] = $r;
		}

		self::log_results( $order, $results, self::META_SENT );
		return $results;
	}

	public static function send_completed( $order ) {
		$phone = self::customer_phone( $order );
		$text  = Commandly_Message::render( Commandly_Settings::get( 'msg_completed' ), $order );
		$r     = Commandly_Sender::send( $phone, $text, Commandly_Settings::get( 'cloud_tpl_completed' ), Commandly_Message::template_params( $order ), 'customer' );
		$r['message'] = __( 'Customer (order on its way)', 'commandly' ) . ': ' . $r['message'];
		self::log_results( $order, array( $r ), self::META_COMPLETED );
		return array( $r );
	}

	public static function customer_phone( $order ) {
		$raw     = $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_billing_phone();
		$country = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		return Commandly_Settings::normalize_phone( $raw, $country );
	}

	protected static function log_results( $order, $results, $meta_key ) {
		$lines = array();
		$any   = false;
		foreach ( $results as $r ) {
			$any     = $any || ! empty( $r['ok'] );
			$lines[] = ( ! empty( $r['ok'] ) ? '✅ ' : '⚠️ ' ) . $r['message'];
		}
		if ( $lines ) {
			$order->add_order_note( "WhatsApp:\n" . implode( "\n", $lines ) );
		}
		$order->update_meta_data( $meta_key, $any ? current_time( 'mysql' ) : 'failed' );
		$order->save_meta_data();
	}

	/**
	 * Thank-you page: button to send the order to the store on WhatsApp
	 * (works without any API).
	 */
	public static function thankyou_button( $order_id ) {
		if ( ! Commandly_Settings::is_on( 'enabled' ) || ! Commandly_Settings::is_on( 'thankyou_button' ) ) {
			return;
		}
		$order   = wc_get_order( $order_id );
		$vendors = Commandly_Settings::vendor_phones();
		if ( ! $order || ! $vendors ) {
			return;
		}
		$link = Commandly_Message::wa_link( $vendors[0], Commandly_Message::render( Commandly_Settings::get( 'msg_thankyou' ), $order ) );
		?>
		<div class="commandly-thankyou">
			<p class="commandly-thankyou__txt"><strong><?php esc_html_e( 'Follow your order on WhatsApp', 'commandly' ); ?></strong><br><?php esc_html_e( 'Send us your order summary in one click and we will confirm the delivery directly on WhatsApp.', 'commandly' ); ?></p>
			<a class="commandly-btn" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">
				<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.3Z"/></svg>
				<?php esc_html_e( 'Send my order on WhatsApp', 'commandly' ); ?>
			</a>
		</div>
		<style>
			.commandly-thankyou{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin:0 0 28px;padding:18px 20px;border:1px solid #d6f0dd;background:#f1fbf4;border-radius:10px}
			.commandly-thankyou__txt{margin:0;flex:1 1 260px;line-height:1.5}
			.commandly-btn{display:inline-flex;align-items:center;gap:10px;background:#25d366;color:#fff!important;font-weight:700;padding:12px 20px;border-radius:30px;text-decoration:none!important;white-space:nowrap}
			.commandly-btn:hover{background:#1ebe5a}
		</style>
		<?php
	}

	public static function order_actions( $actions ) {
		$actions['commandly_resend'] = __( 'Send order on WhatsApp (customer + store owner)', 'commandly' );
		return $actions;
	}

	public static function action_resend( $order ) {
		self::send_new_order( $order );
	}
}
