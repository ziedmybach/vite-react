<?php
/**
 * Administration : page de réglages, test d'envoi, boîte « WhatsApp » dans la commande.
 *
 * @package FMC_WhatsApp
 */

defined( 'ABSPATH' ) || exit;

class FMC_WA_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_fmc_wa_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ), 30 );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', 'WhatsApp Commandes', 'WhatsApp Commandes', 'manage_woocommerce', 'fmc-whatsapp', array( __CLASS__, 'page' ) );
	}

	public static function register() {
		register_setting( 'fmc_wa', FMC_WA_OPTION, array( 'sanitize_callback' => array( 'FMC_WA_Settings', 'sanitize' ) ) );
	}

	protected static function field_name( $k ) {
		return FMC_WA_OPTION . '[' . $k . ']';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$s        = FMC_WA_Settings::all();
		$statuses = wc_get_order_statuses();
		$notice   = get_transient( 'fmc_wa_test_result_' . get_current_user_id() );
		delete_transient( 'fmc_wa_test_result_' . get_current_user_id() );
		$vars = '{order_number} {first_name} {full_name} {phone} {email} {address} {items} {subtotal} {total} {payment_method} {shipping_method} {note} {order_url} {admin_url} {site_name} {shop_phone} {order_date}';
		?>
		<div class="wrap fmc-wa">
			<h1>WhatsApp Commandes</h1>
			<p>Envoie automatiquement chaque nouvelle commande sur WhatsApp <strong>au vendeur</strong> et <strong>au client</strong>, et ajoute un bouton WhatsApp sur la page « Commande reçue ».</p>

			<?php if ( $notice ) : ?>
				<div class="notice <?php echo esc_attr( $notice['ok'] ? 'notice-success' : 'notice-error' ); ?>"><p><?php echo nl2br( esc_html( $notice['message'] ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'fmc_wa' ); ?>

				<h2>Général</h2>
				<table class="form-table" role="presentation">
					<tr><th>Activer</th><td><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'enabled' ) ); ?>" value="yes" <?php checked( $s['enabled'], 'yes' ); ?>> Activer les notifications WhatsApp</label></td></tr>
					<tr><th><label for="fmc-vendor">Numéro(s) WhatsApp du vendeur</label></th><td><input id="fmc-vendor" class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'vendor_phones' ) ); ?>" value="<?php echo esc_attr( $s['vendor_phones'] ); ?>" placeholder="+33 7 44 47 08 02, +33 6 …"><p class="description">Un ou plusieurs numéros séparés par des virgules. Format international conseillé (+33…).</p></td></tr>
					<tr><th><label for="fmc-cc">Indicatif pays par défaut</label></th><td><input id="fmc-cc" class="small-text" type="text" name="<?php echo esc_attr( self::field_name( 'country_code' ) ); ?>" value="<?php echo esc_attr( $s['country_code'] ); ?>"> <span class="description">33 pour la France : « 06 12 34 56 78 » devient 33612345678.</span></td></tr>
					<tr><th><label for="fmc-shop">Téléphone affiché aux clients</label></th><td><input id="fmc-shop" class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'shop_phone' ) ); ?>" value="<?php echo esc_attr( $s['shop_phone'] ); ?>"></td></tr>
					<tr><th>Envoyer quand la commande passe en</th><td>
						<?php foreach ( $statuses as $key => $label ) : $k = substr( $key, 3 ); ?>
							<label style="display:inline-block;margin-right:14px"><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'send_statuses' ) ); ?>[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['send_statuses'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<p class="description">Recommandé : « En cours » (payée par carte ou paiement à la livraison) et « En attente ». L'envoi n'a lieu qu'une seule fois par commande.</p>
					</td></tr>
					<tr><th>Destinataires</th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'notify_vendor' ) ); ?>" value="yes" <?php checked( $s['notify_vendor'], 'yes' ); ?>> Vendeur : nouvelle commande</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'notify_customer' ) ); ?>" value="yes" <?php checked( $s['notify_customer'], 'yes' ); ?>> Client : confirmation de commande</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'notify_completed' ) ); ?>" value="yes" <?php checked( $s['notify_completed'], 'yes' ); ?>> Client : « commande en route » quand la commande passe en « Terminée »</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'thankyou_button' ) ); ?>" value="yes" <?php checked( $s['thankyou_button'], 'yes' ); ?>> Bouton « Envoyer ma commande sur WhatsApp » sur la page « Commande reçue » (sans API)</label>
					</td></tr>
				</table>

				<h2>Envoi automatique</h2>
				<table class="form-table" role="presentation">
					<tr><th>Fournisseur</th><td>
						<label><input type="radio" name="<?php echo esc_attr( self::field_name( 'provider' ) ); ?>" value="none" <?php checked( $s['provider'], 'none' ); ?>> Aucun : liens wa.me uniquement (bouton client + boîte WhatsApp dans la commande)</label><br>
						<label><input type="radio" name="<?php echo esc_attr( self::field_name( 'provider' ) ); ?>" value="cloud" <?php checked( $s['provider'], 'cloud' ); ?>> <strong>WhatsApp Cloud API (Meta, officiel)</strong> : vendeur + clients</label><br>
						<label><input type="radio" name="<?php echo esc_attr( self::field_name( 'provider' ) ); ?>" value="callmebot" <?php checked( $s['provider'], 'callmebot' ); ?>> CallMeBot (gratuit) : vendeur uniquement</label>
					</td></tr>
				</table>

				<h3>WhatsApp Cloud API</h3>
				<p class="description">Meta for Developers → votre app → WhatsApp → Configuration de l'API : copiez le <em>jeton d'accès permanent</em> (utilisateur système) et l'<em>ID du numéro de téléphone</em>. Pour écrire à un client qui ne vous a jamais écrit, Meta impose un <strong>modèle de message approuvé</strong>. Les paramètres envoyés sont {{1}} prénom, {{2}} n° de commande, {{3}} total, {{4}} articles et {{5}} adresse.</p>
				<table class="form-table" role="presentation">
					<tr><th>Jeton d'accès</th><td><input class="regular-text" type="password" autocomplete="new-password" name="<?php echo esc_attr( self::field_name( 'cloud_token' ) ); ?>" value="" placeholder="<?php echo $s['cloud_token'] ? esc_attr( '•••••••• enregistré (laisser vide pour conserver)' ) : ''; ?>">
						<?php if ( $s['cloud_token'] ) : ?><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'cloud_token_clear' ) ); ?>" value="1"> supprimer</label><?php endif; ?></td></tr>
					<tr><th>ID du numéro de téléphone</th><td><input class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_phone_id' ) ); ?>" value="<?php echo esc_attr( $s['cloud_phone_id'] ); ?>"></td></tr>
					<tr><th>Version de l'API</th><td><input class="small-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_api_version' ) ); ?>" value="<?php echo esc_attr( $s['cloud_api_version'] ); ?>"></td></tr>
					<tr><th>Modèle « confirmation client »</th><td><input class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_tpl_customer' ) ); ?>" value="<?php echo esc_attr( $s['cloud_tpl_customer'] ); ?>" placeholder="ex. confirmation_commande"></td></tr>
					<tr><th>Modèle « commande en route »</th><td><input class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_tpl_completed' ) ); ?>" value="<?php echo esc_attr( $s['cloud_tpl_completed'] ); ?>" placeholder="ex. commande_en_route"></td></tr>
					<tr><th>Modèle « vendeur »</th><td><input class="regular-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_tpl_vendor' ) ); ?>" value="<?php echo esc_attr( $s['cloud_tpl_vendor'] ); ?>" placeholder="facultatif"><p class="description">Laissez vide pour envoyer le message texte complet ci-dessous (possible si le vendeur a écrit au numéro de la boutique dans les 24 dernières heures).</p></td></tr>
					<tr><th>Langue des modèles</th><td><input class="small-text" type="text" name="<?php echo esc_attr( self::field_name( 'cloud_tpl_lang' ) ); ?>" value="<?php echo esc_attr( $s['cloud_tpl_lang'] ); ?>"></td></tr>
				</table>

				<h3>CallMeBot (vendeur)</h3>
				<p class="description">Depuis le WhatsApp du vendeur, envoyez « I allow callmebot to send me messages » au +34 644 66 32 62 pour recevoir la clé API. La clé est liée à un seul numéro : indiquez ce numéro en premier dans « Numéro(s) WhatsApp du vendeur ».</p>
				<table class="form-table" role="presentation">
					<tr><th>Clé API CallMeBot</th><td><input class="regular-text" type="password" autocomplete="new-password" name="<?php echo esc_attr( self::field_name( 'callmebot_apikey' ) ); ?>" value="" placeholder="<?php echo $s['callmebot_apikey'] ? esc_attr( '•••• enregistrée (laisser vide pour conserver)' ) : ''; ?>">
						<?php if ( $s['callmebot_apikey'] ) : ?><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'callmebot_apikey_clear' ) ); ?>" value="1"> supprimer</label><?php endif; ?></td></tr>
				</table>

				<h2>Messages</h2>
				<p class="description">Variables : <code><?php echo esc_html( $vars ); ?></code>. Mise en forme WhatsApp : *gras*, _italique_.</p>
				<table class="form-table" role="presentation">
					<?php
					foreach ( array(
						'msg_vendor'    => 'Message au vendeur',
						'msg_customer'  => 'Confirmation au client',
						'msg_completed' => 'Commande en route (client)',
						'msg_thankyou'  => 'Message prérempli du bouton client',
					) as $k => $label ) :
						?>
						<tr><th><?php echo esc_html( $label ); ?></th><td><textarea class="large-text code" rows="9" name="<?php echo esc_attr( self::field_name( $k ) ); ?>"><?php echo esc_textarea( $s[ $k ] ); ?></textarea></td></tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( 'Enregistrer les réglages' ); ?>
			</form>

			<hr>
			<h2>Tester</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fmc_wa_test">
				<?php wp_nonce_field( 'fmc_wa_test' ); ?>
				<p>
					<label>Commande à utiliser (n°) : <input type="number" name="order_id" class="small-text" placeholder="dernière"></label>
					<label style="margin-left:12px">Envoyer à : <input type="text" name="test_phone" class="regular-text" placeholder="numéro vendeur par défaut"></label>
				</p>
				<p class="description">Envoie le message « vendeur » de la commande choisie (ou de la dernière commande) au numéro indiqué, via le fournisseur sélectionné. Avec le fournisseur « Aucun », affiche simplement l'aperçu et le lien wa.me.</p>
				<?php submit_button( 'Envoyer un message test', 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	public static function handle_test() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'fmc_wa_test' ) ) {
			wp_die( 'Non autorisé.' );
		}
		$order_id = absint( $_POST['order_id'] ?? 0 );
		if ( ! $order_id ) {
			$ids      = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids', 'type' => 'shop_order' ) );
			$order_id = $ids ? (int) $ids[0] : 0;
		}
		$order = $order_id ? wc_get_order( $order_id ) : false;
		$phone = FMC_WA_Settings::normalize_phone( sanitize_text_field( wp_unslash( $_POST['test_phone'] ?? '' ) ) );
		if ( ! $phone ) {
			$v     = FMC_WA_Settings::vendor_phones();
			$phone = $v ? $v[0] : '';
		}
		if ( ! $order ) {
			$res = array( 'ok' => false, 'message' => 'Aucune commande trouvée pour le test.' );
		} else {
			$text = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_vendor' ), $order );
			if ( 'none' === FMC_WA_Settings::get( 'provider' ) ) {
				$res = array( 'ok' => true, 'message' => "Aperçu (aucun fournisseur d'envoi configuré) :\n\n" . $text . "\n\nLien wa.me : " . ( $phone ? FMC_WA_Message::wa_link( $phone, $text ) : '(numéro vendeur manquant)' ) );
			} else {
				$res = FMC_WA_Sender::send( $phone, '[TEST] ' . $text, FMC_WA_Settings::get( 'cloud_tpl_vendor' ), FMC_WA_Message::template_params( $order ), 'vendor' );
				$res['message'] = 'Test commande n°' . $order->get_order_number() . ' vers +' . $phone . ' : ' . $res['message'];
			}
		}
		set_transient( 'fmc_wa_test_result_' . get_current_user_id(), $res, 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=fmc-whatsapp' ) );
		exit;
	}

	/**
	 * Boîte « WhatsApp » dans l'écran de commande : liens directs vers le client et aperçu.
	 */
	public static function meta_box() {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'fmc-wa-box', 'WhatsApp', array( __CLASS__, 'render_box' ), $screen, 'side', 'high' );
		}
	}

	public static function render_box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		$phone = FMC_WA_Orders::customer_phone( $order );
		$sent  = $order->get_meta( FMC_WA_Orders::META_SENT );
		if ( $phone ) {
			$confirm = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_customer' ), $order );
			$route   = FMC_WA_Message::render( FMC_WA_Settings::get( 'msg_completed' ), $order );
			echo '<p><a class="button" style="width:100%;text-align:center;margin-bottom:6px" target="_blank" rel="noopener" href="' . esc_url( FMC_WA_Message::wa_link( $phone, $confirm ) ) . '">💬 Confirmer au client</a>';
			echo '<a class="button" style="width:100%;text-align:center" target="_blank" rel="noopener" href="' . esc_url( FMC_WA_Message::wa_link( $phone, $route ) ) . '">🚚 « Commande en route »</a></p>';
			echo '<p class="description">Client : +' . esc_html( $phone ) . '</p>';
		} else {
			echo '<p>Pas de numéro de téléphone valide pour ce client.</p>';
		}
		if ( $sent ) {
			echo '<p class="description">Envoi automatique : ' . esc_html( 'failed' === $sent ? 'échec (voir les notes)' : ( 'queued' === $sent ? 'en file d\'attente' : 'fait le ' . $sent ) ) . '</p>';
		}
		echo '<p class="description">Renvoyer : menu « Actions de commande » → « Envoyer la commande sur WhatsApp ».</p>';
	}
}
