<?php
/**
 * Déclencheurs côté commandes : envoi automatique, page de remerciement, action manuelle.
 *
 * @package FMC_WhatsApp
 */

defined( 'ABSPATH' ) || exit;

class FMC_WA_Orders {

	const META_SENT      = '_fmc_wa_sent';
	const META_COMPLETED = '_fmc_wa_completed_sent';

	public static function init() {
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
		add_action( FMC_WA_ASYNC_HOOK, array( __CLASS__, 'run_async' ), 10, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'thankyou_button' ), 5 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ) );
		add_action( 'woocommerce_order_action_fmc_wa_resend', array( __CLASS__, 'action_resend' ) );
	}

	/**
	 * Commande payée / validée → envoi (une seule fois) ; commande terminée → « en route ».
	 */
	public static function on_status_changed( $order_id, $from, $to, $order ) {
		if ( ! FMC_WA_Settings::is_on( 'enabled' ) || 'none' === FMC_WA_Settings::get( 'provider' ) ) {
			return;
		}
		if ( in_array( $to, (array) FMC_WA_Settings::get( 'send_statuses' ), true ) && ! $order->get_meta( self::META_SENT ) ) {
			$order->update_meta_data( self::META_SENT, 'queued' );
			$order->save_meta_data();
			self::queue( $order_id, 'new' );
		}
		if ( 'completed' === $to && FMC_WA_Settings::is_on( 'notify_completed' ) && ! $order->get_meta( self::META_COMPLETED ) ) {
			$order->update_meta_data( self::META_COMPLETED, 'queued' );
			$order->save_meta_data();
			self::queue( $order_id, 'completed' );
		}
	}

	/**
	 * Envoi en tâche de fond (Action Scheduler) pour ne pas ralentir la validation de commande.
	 */
	protected static function queue( $order_id, $type ) {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( FMC_WA_ASYNC_HOOK, array( 'order_id' => (int) $order_id, 'type' => $type ), 'fmc-whatsapp' );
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
	 * Envoie la nouvelle commande au(x) vendeur(s) et au client.
	 *
	 * @param WC_Order $order Commande.
	 * @return array Résultats.
	 */
	public static function send_new_order( $order ) {
		$results = array();
		$params  = FMC_WA_Message::template_params( $order );

		if ( FMC_WA_Settings::is_on( 'notify_vendor' ) ) {
			$text = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_vendor' ), $order );
			$vendors = FMC_WA_Settings::vendor_phones();
			if ( 'callmebot' === FMC_WA_Settings::get( 'provider' ) ) {
				$vendors = array_slice( $vendors, 0, 1 ); // Clé CallMeBot liée à un seul numéro.
			}
			if ( ! $vendors ) {
				$results[] = array( 'ok' => false, 'message' => 'Vendeur : aucun numéro WhatsApp vendeur configuré.' );
			}
			foreach ( $vendors as $phone ) {
				$r         = FMC_WA_Sender::send( $phone, $text, FMC_WA_Settings::get( 'cloud_tpl_vendor' ), $params, 'vendor' );
				$r['message'] = 'Vendeur +' . $phone . ' : ' . $r['message'];
				$results[] = $r;
			}
		}

		if ( FMC_WA_Settings::is_on( 'notify_customer' ) ) {
			$phone = self::customer_phone( $order );
			$text  = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_customer' ), $order );
			$r     = FMC_WA_Sender::send( $phone, $text, FMC_WA_Settings::get( 'cloud_tpl_customer' ), $params, 'customer' );
			$r['message'] = 'Client ' . ( $phone ? '+' . $phone : '(sans numéro)' ) . ' : ' . $r['message'];
			$results[] = $r;
		}

		self::log_results( $order, $results, self::META_SENT );
		return $results;
	}

	public static function send_completed( $order ) {
		$phone = self::customer_phone( $order );
		$text  = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_completed' ), $order );
		$r     = FMC_WA_Sender::send( $phone, $text, FMC_WA_Settings::get( 'cloud_tpl_completed' ), FMC_WA_Message::template_params( $order ), 'customer' );
		$r['message'] = 'Client (commande en route) : ' . $r['message'];
		self::log_results( $order, array( $r ), self::META_COMPLETED );
		return array( $r );
	}

	public static function customer_phone( $order ) {
		$raw     = $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_billing_phone();
		$country = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		return FMC_WA_Settings::normalize_phone( $raw, $country );
	}

	protected static function log_results( $order, $results, $meta_key ) {
		$lines = array();
		$any   = false;
		foreach ( $results as $r ) {
			$any     = $any || ! empty( $r['ok'] );
			$lines[] = ( ! empty( $r['ok'] ) ? '✅ ' : '⚠️ ' ) . $r['message'];
		}
		if ( $lines ) {
			$order->add_order_note( "WhatsApp :\n" . implode( "\n", $lines ) );
		}
		$order->update_meta_data( $meta_key, $any ? current_time( 'mysql' ) : 'failed' );
		$order->save_meta_data();
	}

	/**
	 * Page « Commande reçue » : bouton pour envoyer la commande au magasin sur WhatsApp
	 * (fonctionne sans aucune API).
	 */
	public static function thankyou_button( $order_id ) {
		if ( ! FMC_WA_Settings::is_on( 'enabled' ) || ! FMC_WA_Settings::is_on( 'thankyou_button' ) ) {
			return;
		}
		$order   = wc_get_order( $order_id );
		$vendors = FMC_WA_Settings::vendor_phones();
		if ( ! $order || ! $vendors ) {
			return;
		}
		$link = FMC_WA_Message::wa_link( $vendors[0], FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_thankyou' ), $order ) );
		?>
		<div class="fmc-wa-thankyou">
			<p class="fmc-wa-thankyou__txt"><strong>Suivez votre commande sur WhatsApp</strong><br>Envoyez-nous votre récapitulatif en un clic : nous vous confirmons la livraison directement sur WhatsApp.</p>
			<a class="fmc-wa-btn" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">
				<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.3Z"/></svg>
				Envoyer ma commande sur WhatsApp
			</a>
		</div>
		<style>
			.fmc-wa-thankyou{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin:0 0 28px;padding:18px 20px;border:1px solid #d6f0dd;background:#f1fbf4;border-radius:10px}
			.fmc-wa-thankyou__txt{margin:0;flex:1 1 260px;line-height:1.5}
			.fmc-wa-btn{display:inline-flex;align-items:center;gap:10px;background:#25d366;color:#fff!important;font-weight:700;padding:12px 20px;border-radius:30px;text-decoration:none!important;white-space:nowrap}
			.fmc-wa-btn:hover{background:#1ebe5a}
		</style>
		<?php
	}

	public static function order_actions( $actions ) {
		$actions['fmc_wa_resend'] = 'Envoyer la commande sur WhatsApp (client + vendeur)';
		return $actions;
	}

	public static function action_resend( $order ) {
		self::send_new_order( $order );
	}
}
