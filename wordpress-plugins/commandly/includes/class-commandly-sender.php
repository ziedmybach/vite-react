<?php
/**
 * Sends messages through WhatsApp providers.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Sender {

	/**
	 * Sends a message.
	 *
	 * @param string $to       International number without "+".
	 * @param string $text     Texte libre.
	 * @param string $template Cloud API template name (optional).
	 * @param array  $params   Template parameters.
	 * @param string $role     vendor | customer (CallMeBot: store owner only).
	 * @return array { ok: bool, provider: string, message: string }
	 */
	public static function send( $to, $text, $template = '', $params = array(), $role = 'vendor' ) {
		$provider = Commandly_Settings::get( 'provider' );
		if ( ! $to ) {
			return self::result( false, $provider, __( 'Missing or invalid WhatsApp number.', 'commandly' ) );
		}
		switch ( $provider ) {
			case 'cloud':
				return self::send_cloud( $to, $text, $template, $params );
			case 'callmebot':
				if ( 'vendor' !== $role ) {
					return self::result( false, $provider, __( 'CallMeBot can only message the store owner. Set up the WhatsApp Cloud API to message customers.', 'commandly' ) );
				}
				return self::send_callmebot( $to, $text );
			default:
				return self::result( false, 'none', __( 'No automatic sending provider configured (click-to-chat links only).', 'commandly' ) );
		}
	}

	/**
	 * WhatsApp Cloud API (Meta). Docs: https://developers.facebook.com/docs/whatsapp/cloud-api/
	 * Outside the 24-hour window, Meta requires an approved template.
	 */
	protected static function send_cloud( $to, $text, $template, $params ) {
		$token = Commandly_Settings::get( 'cloud_token' );
		$pid   = Commandly_Settings::get( 'cloud_phone_id' );
		if ( ! $token || ! $pid ) {
			return self::result( false, 'cloud', __( 'WhatsApp Cloud API token or phone number ID is missing.', 'commandly' ) );
		}
		$version = preg_replace( '/[^v0-9.]/', '', Commandly_Settings::get( 'cloud_api_version' ) ) ?: 'v21.0';
		$url     = sprintf( 'https://graph.facebook.com/%s/%s/messages', $version, rawurlencode( $pid ) );

		if ( $template ) {
			$body = array(
				'messaging_product' => 'whatsapp',
				'to'                => $to,
				'type'              => 'template',
				'template'          => array(
					'name'     => $template,
					'language' => array( 'code' => Commandly_Settings::get( 'cloud_tpl_lang' ) ?: 'fr' ),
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
			return self::result( true, 'cloud', sprintf( /* translators: %s: WhatsApp message ID. */ __( 'Sent (id %s)', 'commandly' ), $json['messages'][0]['id'] ) . ( $template ? ' – template ' . $template : '' ) );
		}
		$err = isset( $json['error']['message'] ) ? $json['error']['message'] : wp_remote_retrieve_body( $res );
		if ( isset( $json['error']['code'] ) && 131047 === (int) $json['error']['code'] ) {
			$err .= ' – ' . __( 'Outside the 24-hour window: set an approved template in the settings.', 'commandly' );
		}
		return self::result( false, 'cloud', sprintf( /* translators: %s: HTTP status code. */ __( 'Error %s:', 'commandly' ), $code ) . ' ' . mb_substr( (string) $err, 0, 300 ) );
	}

	/**
	 * CallMeBot (free, only to a number that activated the bot).
	 * Docs: https://www.callmebot.com/blog/free-api-whatsapp-messages/
	 */
	protected static function send_callmebot( $to, $text ) {
		$key = Commandly_Settings::get( 'callmebot_apikey' );
		if ( ! $key ) {
			return self::result( false, 'callmebot', __( 'CallMeBot API key is missing.', 'commandly' ) );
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
		return self::result( $ok, 'callmebot', ( $ok ? __( 'Sent', 'commandly' ) : sprintf( /* translators: %s: HTTP status code. */ __( 'Error %s', 'commandly' ), $code ) ) . ': ' . mb_substr( trim( $body ), 0, 200 ) );
	}

	protected static function result( $ok, $provider, $message ) {
		$r = array( 'ok' => (bool) $ok, 'provider' => $provider, 'message' => $message );
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $ok ? 'info' : 'warning', '[' . $provider . '] ' . $message, array( 'source' => 'commandly' ) );
		}
		return $r;
	}
}
