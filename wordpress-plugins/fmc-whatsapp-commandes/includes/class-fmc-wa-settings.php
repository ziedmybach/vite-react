<?php
/**
 * Réglages de l'extension.
 *
 * @package FMC_WhatsApp
 */

defined( 'ABSPATH' ) || exit;

class FMC_WA_Settings {

	public static function defaults() {
		return array(
			'enabled'               => 'yes',
			'provider'              => 'none', // none | cloud | callmebot.
			'vendor_phones'         => '',
			'country_code'          => '33',
			'send_statuses'         => array( 'processing', 'on-hold' ),
			'notify_vendor'         => 'yes',
			'notify_customer'       => 'yes',
			'notify_completed'      => 'yes',
			'thankyou_button'       => 'yes',
			'cloud_token'           => '',
			'cloud_phone_id'        => '',
			'cloud_api_version'     => 'v21.0',
			'cloud_tpl_customer'    => '',
			'cloud_tpl_vendor'      => '',
			'cloud_tpl_completed'   => '',
			'cloud_tpl_lang'        => 'fr',
			'callmebot_apikey'      => '',
			'msg_vendor'            => "🛒 *Nouvelle commande n°{order_number}* – {site_name}\n\n👤 {full_name}\n📞 {phone}\n📍 {address}\n\n🧾 *Articles*\n{items}\n\n🚚 {shipping_method}\n💳 {payment_method}\n💰 *Total : {total}*\n📝 {note}\n\n🔗 {admin_url}",
			'msg_customer'          => "Bonjour {first_name} 👋\n\nMerci pour votre commande *n°{order_number}* chez {site_name} !\n\n🧾 *Récapitulatif*\n{items}\n\n💰 *Total : {total}* ({payment_method})\n📍 Livraison : {address}\n\nNous préparons votre commande et vous livrons au plus vite. Une question ? Répondez à ce message ou appelez-nous au {shop_phone}.",
			'msg_completed'         => "Bonjour {first_name} 🚚\n\nVotre commande *n°{order_number}* est en route ! Notre livreur arrive très bientôt.\n\nMerci de votre confiance – {site_name}",
			'msg_thankyou'          => "Bonjour {site_name} 👋\nJe viens de passer la commande *n°{order_number}* :\n\n{items}\n\n💰 Total : {total}\n📍 {address}\n👤 {full_name} – {phone}",
			'shop_phone'            => '07 44 47 08 02',
		);
	}

	public static function all() {
		$saved = get_option( FMC_WA_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function is_on( $key ) {
		return 'yes' === self::get( $key );
	}

	/**
	 * Numéros vendeur normalisés (format international sans « + »).
	 *
	 * @return string[]
	 */
	public static function vendor_phones() {
		$out = array();
		foreach ( preg_split( '/[,;\n]+/', (string) self::get( 'vendor_phones' ) ) as $p ) {
			$n = self::normalize_phone( $p );
			if ( $n ) {
				$out[] = $n;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Convertit un numéro saisi (06 12 34 56 78, +33 6…, 0033 6…) en 33612345678.
	 *
	 * @param string $phone   Numéro brut.
	 * @param string $country Code pays de la commande (FR, BE…), facultatif.
	 * @return string Numéro E.164 sans « + », ou '' si invalide.
	 */
	public static function normalize_phone( $phone, $country = '' ) {
		$phone = trim( (string) $phone );
		if ( '' === $phone ) {
			return '';
		}
		$plus   = 0 === strpos( $phone, '+' );
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( '' === $digits ) {
			return '';
		}
		if ( $plus ) {
			// Déjà international.
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
		} else {
			$cc = self::get( 'country_code' );
			if ( $country && function_exists( 'WC' ) && WC()->countries ) {
				$calling = WC()->countries->get_country_calling_code( $country );
				if ( is_array( $calling ) ) {
					$calling = reset( $calling );
				}
				if ( $calling ) {
					$cc = ltrim( $calling, '+' );
				}
			}
			$cc = preg_replace( '/\D+/', '', (string) $cc );
			if ( $cc && 0 === strpos( $digits, $cc ) && strlen( $digits ) > 10 ) {
				// Déjà préfixé par l'indicatif sans « + » (ex. 33612345678).
			} else {
				$digits = $cc . ltrim( $digits, '0' );
			}
		}
		$len = strlen( $digits );
		return ( $len >= 8 && $len <= 15 ) ? $digits : '';
	}

	/**
	 * Nettoie les réglages envoyés par le formulaire.
	 *
	 * @param array $input Données brutes.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$old = self::all();
		$d   = self::defaults();
		$out = array();
		foreach ( array( 'enabled', 'notify_vendor', 'notify_customer', 'notify_completed', 'thankyou_button' ) as $k ) {
			$out[ $k ] = empty( $input[ $k ] ) ? 'no' : 'yes';
		}
		$out['provider'] = in_array( $input['provider'] ?? '', array( 'none', 'cloud', 'callmebot' ), true ) ? $input['provider'] : 'none';
		foreach ( array( 'vendor_phones', 'shop_phone', 'cloud_phone_id', 'cloud_api_version', 'cloud_tpl_customer', 'cloud_tpl_vendor', 'cloud_tpl_completed', 'cloud_tpl_lang', 'country_code' ) as $k ) {
			$out[ $k ] = sanitize_text_field( wp_unslash( $input[ $k ] ?? $d[ $k ] ) );
		}
		$out['country_code'] = preg_replace( '/\D+/', '', $out['country_code'] ) ?: '33';
		// Secrets : champ vide = on garde l'ancienne valeur.
		foreach ( array( 'cloud_token', 'callmebot_apikey' ) as $k ) {
			$v         = trim( sanitize_text_field( wp_unslash( $input[ $k ] ?? '' ) ) );
			$out[ $k ] = ( '' === $v ) ? $old[ $k ] : $v;
			if ( ! empty( $input[ $k . '_clear' ] ) ) {
				$out[ $k ] = '';
			}
		}
		foreach ( array( 'msg_vendor', 'msg_customer', 'msg_completed', 'msg_thankyou' ) as $k ) {
			$v         = sanitize_textarea_field( wp_unslash( $input[ $k ] ?? '' ) );
			$out[ $k ] = '' === trim( $v ) ? $d[ $k ] : $v;
		}
		$statuses = array_map( 'sanitize_key', (array) ( $input['send_statuses'] ?? array() ) );
		$out['send_statuses'] = $statuses ? $statuses : $d['send_statuses'];
		return $out;
	}
}
