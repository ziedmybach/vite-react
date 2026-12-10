<?php
/**
 * Settings storage and helpers.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Settings {

	/**
	 * Default settings. Message templates are translatable so a French site gets French messages.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'             => 'yes',
			'provider'            => 'none', // none | cloud | callmebot.
			'vendor_phones'       => '',
			'country_code'        => self::guess_country_code(),
			'send_statuses'       => array( 'processing', 'on-hold' ),
			'notify_vendor'       => 'yes',
			'notify_customer'     => 'yes',
			'notify_completed'    => 'yes',
			'thankyou_button'     => 'yes',
			'forms_enabled'       => 'yes',
			'forms_exclude'       => '',
			'cloud_tpl_form'      => '',
			'cloud_token'         => '',
			'cloud_phone_id'      => '',
			'cloud_api_version'   => 'v21.0',
			'cloud_tpl_customer'  => '',
			'cloud_tpl_vendor'    => '',
			'cloud_tpl_completed' => '',
			'cloud_tpl_lang'      => self::guess_language(),
			'callmebot_apikey'    => '',
			'shop_phone'          => '',
			/* translators: WhatsApp message sent to the store owner. Keep the {placeholders}. */
			'msg_vendor'          => __( "🛒 *New order #{order_number}* – {site_name}\n\n👤 {full_name}\n📞 {phone}\n📍 {address}\n\n🧾 *Items*\n{items}\n\n🚚 {shipping_method}\n💳 {payment_method}\n💰 *Total: {total}*\n📝 {note}\n\n🔗 {admin_url}", 'commandly' ),
			/* translators: WhatsApp confirmation sent to the customer. Keep the {placeholders}. */
			'msg_customer'        => __( "Hello {first_name} 👋\n\nThank you for your order *#{order_number}* at {site_name}!\n\n🧾 *Summary*\n{items}\n\n💰 *Total: {total}* ({payment_method})\n📍 Delivery: {address}\n\nWe are preparing your order. Any question? Just reply to this message.", 'commandly' ),
			/* translators: WhatsApp message sent to the customer when the order is completed. */
			'msg_completed'       => __( "Hello {first_name} 🚚\n\nYour order *#{order_number}* is on its way!\n\nThank you for your trust – {site_name}", 'commandly' ),
			/* translators: WhatsApp message sent to the site owner for a contact form submission. Keep the {placeholders}. */
			'msg_form'            => __( "📩 *New message* – {form_name}\n{site_name}\n\n{fields}\n\n🌐 {page_url}\n💬 {reply_link}", 'commandly' ),
			/* translators: Prefilled message of the customer button on the thank-you page. */
			'msg_thankyou'        => __( "Hello {site_name} 👋\nI just placed order *#{order_number}*:\n\n{items}\n\n💰 Total: {total}\n📍 {address}\n👤 {full_name} – {phone}", 'commandly' ),
		);
	}

	protected static function guess_country_code() {
		$country = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '';
		if ( $country && WC()->countries ) {
			$code = WC()->countries->get_country_calling_code( $country );
			if ( is_array( $code ) ) {
				$code = reset( $code );
			}
			$code = preg_replace( '/\D+/', '', (string) $code );
			if ( $code ) {
				return $code;
			}
		}
		return '33';
	}

	protected static function guess_language() {
		$locale = determine_locale();
		return $locale ? strtolower( substr( $locale, 0, 2 ) ) : 'en';
	}

	public static function all() {
		$saved = get_option( COMMANDLY_OPTION, array() );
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
	 * Normalized store owner numbers (international format, digits only).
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
	 * Turns "06 12 34 56 78", "+33 6…" or "0033 6…" into "33612345678".
	 *
	 * @param string $phone   Raw number.
	 * @param string $country ISO country of the order (FR, BE…), optional.
	 * @return string Digits only, or '' when invalid.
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
		if ( ! $plus ) {
			if ( 0 === strpos( $digits, '00' ) ) {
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
				if ( ! ( $cc && 0 === strpos( $digits, $cc ) && strlen( $digits ) > 10 ) ) {
					$digits = $cc . ltrim( $digits, '0' );
				}
			}
		}
		$len = strlen( $digits );
		return ( $len >= 8 && $len <= 15 ) ? $digits : '';
	}

	/**
	 * Sanitizes the settings form.
	 *
	 * @param array $input Raw data.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = self::all();
		$d     = self::defaults();
		$out   = array();
		foreach ( array( 'enabled', 'notify_vendor', 'notify_customer', 'notify_completed', 'thankyou_button', 'forms_enabled' ) as $k ) {
			$out[ $k ] = empty( $input[ $k ] ) ? 'no' : 'yes';
		}
		$provider        = isset( $input['provider'] ) ? sanitize_key( $input['provider'] ) : 'none';
		$out['provider'] = in_array( $provider, array( 'none', 'cloud', 'callmebot' ), true ) ? $provider : 'none';
		foreach ( array( 'vendor_phones', 'shop_phone', 'cloud_phone_id', 'cloud_api_version', 'cloud_tpl_customer', 'cloud_tpl_vendor', 'cloud_tpl_completed', 'cloud_tpl_form', 'cloud_tpl_lang', 'country_code', 'forms_exclude' ) as $k ) {
			$out[ $k ] = isset( $input[ $k ] ) ? sanitize_text_field( wp_unslash( $input[ $k ] ) ) : $d[ $k ];
		}
		$out['country_code'] = preg_replace( '/\D+/', '', $out['country_code'] );
		if ( '' === $out['country_code'] ) {
			$out['country_code'] = $d['country_code'];
		}
		// Secrets: an empty field keeps the stored value.
		foreach ( array( 'cloud_token', 'callmebot_apikey' ) as $k ) {
			$v         = isset( $input[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $input[ $k ] ) ) ) : '';
			$out[ $k ] = ( '' === $v ) ? $old[ $k ] : $v;
			if ( ! empty( $input[ $k . '_clear' ] ) ) {
				$out[ $k ] = '';
			}
		}
		foreach ( array( 'msg_vendor', 'msg_customer', 'msg_completed', 'msg_thankyou', 'msg_form' ) as $k ) {
			$v         = isset( $input[ $k ] ) ? sanitize_textarea_field( wp_unslash( $input[ $k ] ) ) : '';
			$out[ $k ] = '' === trim( $v ) ? $d[ $k ] : $v;
		}
		$statuses             = isset( $input['send_statuses'] ) ? array_map( 'sanitize_key', (array) $input['send_statuses'] ) : array();
		$out['send_statuses'] = $statuses ? $statuses : $d['send_statuses'];
		return $out;
	}
}
