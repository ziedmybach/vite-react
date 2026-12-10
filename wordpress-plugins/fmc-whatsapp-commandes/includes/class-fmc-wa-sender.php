<?php
/**
 * Envoi des messages via les fournisseurs WhatsApp.
 *
 * @package FMC_WhatsApp
 */

defined( 'ABSPATH' ) || exit;

class FMC_WA_Sender {

	/**
	 * Envoie un message.
	 *
	 * @param string $to       Numéro international sans « + ».
	 * @param string $text     Texte libre.
	 * @param string $template Nom du modèle Cloud API (facultatif).
	 * @param array  $params   Paramètres du modèle.
	 * @param string $role     vendor | customer (CallMeBot ne sert qu'au vendeur).
	 * @return array { ok: bool, provider: string, message: string }
	 */
	public static function send( $to, $text, $template = '', $params = array(), $role = 'vendor' ) {
		$provider = FMC_WA_Settings::get( 'provider' );
		if ( ! $to ) {
			return self::result( false, $provider, 'Numéro WhatsApp manquant ou invalide.' );
		}
		switch ( $provider ) {
			case 'cloud':
				return self::send_cloud( $to, $text, $template, $params );
			case 'callmebot':
				if ( 'vendor' !== $role ) {
					return self::result( false, $provider, 'CallMeBot ne permet d\'écrire qu\'au vendeur : configurez WhatsApp Cloud API pour écrire aux clients.' );
				}
				return self::send_callmebot( $to, $text );
			default:
				return self::result( false, 'none', 'Aucun fournisseur d\'envoi automatique configuré (mode liens wa.me uniquement).' );
		}
	}

	/**
	 * WhatsApp Cloud API (Meta). Doc : https://developers.facebook.com/docs/whatsapp/cloud-api/
	 * Hors fenêtre de 24 h, Meta impose un modèle (template) approuvé.
	 */
	protected static function send_cloud( $to, $text, $template, $params ) {
		$token = FMC_WA_Settings::get( 'cloud_token' );
		$pid   = FMC_WA_Settings::get( 'cloud_phone_id' );
		if ( ! $token || ! $pid ) {
			return self::result( false, 'cloud', 'Jeton ou identifiant du numéro WhatsApp Cloud API manquant.' );
		}
		$version = preg_replace( '/[^v0-9.]/', '', FMC_WA_Settings::get( 'cloud_api_version' ) ) ?: 'v21.0';
		$url     = sprintf( 'https://graph.facebook.com/%s/%s/messages', $version, rawurlencode( $pid ) );

		if ( $template ) {
			$body = array(
				'messaging_product' => 'whatsapp',
				'to'                => $to,
				'type'              => 'template',
				'template'          => array(
					'name'     => $template,
					'language' => array( 'code' => FMC_WA_Settings::get( 'cloud_tpl_lang' ) ?: 'fr' ),
				),
			);
			if ( $params ) {
				$body['template']['components'] = array(
					array(
						'type'       => 'body',
						'parameters' => array_map( function ( $p ) {
							return array( 'type' => 'text', 'text' => (string) $p );
						}, array_values( $params ) ),
					),
				);
			}
		} else {
			$body = array(
				'messaging_product' => 'whatsapp',
				'recipient_type'    => 'individual',
				'to'                => $to,
				'type'              => 'text',
				'text'              => array( 'preview_url' => false, 'body' => mb_substr( $text, 0, 4096 ) ),
			);
		}

		$res = wp_remote_post( $url, array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $res ) ) {
			return self::result( false, 'cloud', $res->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 200 && $code < 300 && ! empty( $json['messages'][0]['id'] ) ) {
			return self::result( true, 'cloud', 'Envoyé (id ' . $json['messages'][0]['id'] . ')' . ( $template ? ' – modèle « ' . $template . ' »' : '' ) );
		}
		$err = isset( $json['error']['message'] ) ? $json['error']['message'] : wp_remote_retrieve_body( $res );
		if ( isset( $json['error']['code'] ) && 131047 === (int) $json['error']['code'] ) {
			$err .= ' – Hors fenêtre de 24 h : renseignez un modèle approuvé dans les réglages.';
		}
		return self::result( false, 'cloud', 'Erreur ' . $code . ' : ' . mb_substr( (string) $err, 0, 300 ) );
	}

	/**
	 * CallMeBot (gratuit, uniquement vers un numéro qui a activé le bot).
	 * Doc : https://www.callmebot.com/blog/free-api-whatsapp-messages/
	 */
	protected static function send_callmebot( $to, $text ) {
		$key = FMC_WA_Settings::get( 'callmebot_apikey' );
		if ( ! $key ) {
			return self::result( false, 'callmebot', 'Clé API CallMeBot manquante.' );
		}
		$url = add_query_arg( array(
			'phone'  => rawurlencode( '+' . $to ),
			'text'   => rawurlencode( $text ),
			'apikey' => rawurlencode( $key ),
		), 'https://api.callmebot.com/whatsapp.php' );
		$res = wp_remote_get( $url, array( 'timeout' => 25 ) );
		if ( is_wp_error( $res ) ) {
			return self::result( false, 'callmebot', $res->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $res );
		$body = wp_strip_all_tags( wp_remote_retrieve_body( $res ) );
		$ok   = 200 === $code && false === stripos( $body, 'error' ) && false === stripos( $body, 'not ' );
		return self::result( $ok, 'callmebot', ( $ok ? 'Envoyé' : 'Erreur ' . $code ) . ' : ' . mb_substr( trim( $body ), 0, 200 ) );
	}

	protected static function result( $ok, $provider, $message ) {
		$r = array( 'ok' => (bool) $ok, 'provider' => $provider, 'message' => $message );
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $ok ? 'info' : 'warning', '[' . $provider . '] ' . $message, array( 'source' => 'fmc-whatsapp' ) );
		}
		return $r;
	}
}
