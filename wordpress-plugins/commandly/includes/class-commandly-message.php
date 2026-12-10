<?php
/**
 * Builds WhatsApp messages from an order.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Message {

	/**
	 * Placeholder values for an order.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public static function vars( $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			/** @var WC_Order_Item_Product $item */
			$items[] = sprintf(
				'• %d × %s – %s',
				$item->get_quantity(),
				wp_strip_all_tags( $item->get_name() ),
				self::price( $order->get_line_total( $item, true ), $order )
			);
		}
		$fees = array();
		foreach ( $order->get_fees() as $fee ) {
			$fees[] = sprintf( '• %s – %s', wp_strip_all_tags( $fee->get_name() ), self::price( $fee->get_total() + $fee->get_total_tax(), $order ) );
		}
		if ( $fees ) {
			$items = array_merge( $items, $fees );
		}

		$address = self::address( $order );
		$phone   = $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_billing_phone();

		$shipping = $order->get_shipping_method();
		if ( (float) $order->get_shipping_total() > 0 ) {
			$shipping .= ' (' . self::price( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), $order ) . ')';
		}

		return array(
			'{order_number}'    => $order->get_order_number(),
			'{order_date}'      => $order->get_date_created() ? wc_format_datetime( $order->get_date_created(), 'd/m/Y H:i' ) : '',
			'{first_name}'      => $order->get_billing_first_name() ? $order->get_billing_first_name() : $order->get_shipping_first_name(),
			'{full_name}'       => trim( $order->get_formatted_billing_full_name() ),
			'{phone}'           => $phone ? $phone : '—',
			'{email}'           => $order->get_billing_email(),
			'{address}'         => $address ? $address : __( 'Store pickup', 'commandly' ),
			'{items}'           => implode( "\n", $items ),
			'{items_inline}'    => implode( ' | ', array_map( function ( $l ) {
				return ltrim( $l, '• ' );
			}, $items ) ),
			'{subtotal}'        => self::price( $order->get_subtotal(), $order ),
			'{total}'           => self::price( $order->get_total(), $order ),
			'{payment_method}'  => $order->get_payment_method_title() ? $order->get_payment_method_title() : '—',
			'{shipping_method}' => $shipping ? $shipping : '—',
			'{note}'            => $order->get_customer_note() ? wp_strip_all_tags( $order->get_customer_note() ) : '—',
			'{order_url}'       => $order->get_view_order_url(),
			'{admin_url}'       => $order->get_edit_order_url(),
			'{site_name}'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{shop_phone}'      => Commandly_Settings::get( 'shop_phone' ),
		);
	}

	/**
	 * Fills a message template.
	 *
	 * @param string   $template Template with {placeholders}.
	 * @param WC_Order $order    Order.
	 * @return string
	 */
	public static function render( $template, $order ) {
		return trim( apply_filters( 'commandly_message', self::fill( $template, self::vars( $order ) ), $template, $order ) );
	}

	/**
	 * Replaces placeholders and removes lines left empty (e.g. "📝 —").
	 *
	 * @param string $template Template with {placeholders}.
	 * @param array  $vars     Placeholder => value.
	 * @return string
	 */
	public static function fill( $template, $vars ) {
		$text = strtr( (string) $template, $vars );
		$text = preg_replace( '/^\S{1,4} —[ \t]*\n?/mu', '', $text );
		return trim( $text );
	}

	/**
	 * Parameters for an approved WhatsApp Cloud API template:
	 * {{1}} first name, {{2}} order number, {{3}} total, {{4}} items, {{5}} address.
	 * Template parameters cannot contain line breaks.
	 *
	 * @param WC_Order $order Order.
	 * @return string[]
	 */
	public static function template_params( $order ) {
		$v      = self::vars( $order );
		$params = array( $v['{first_name}'], $v['{order_number}'], $v['{total}'], $v['{items_inline}'], $v['{address}'] );
		$params = array_map( function ( $p ) {
			$p = preg_replace( '/\s{2,}|\n|\t/u', ' ', (string) $p );
			return mb_substr( $p !== '' ? $p : '—', 0, 900 );
		}, $params );
		return apply_filters( 'commandly_template_params', $params, $order );
	}

	public static function price( $amount, $order ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
	}

	public static function address( $order ) {
		$parts = $order->has_shipping_address()
			? array( $order->get_shipping_address_1(), $order->get_shipping_address_2(), trim( $order->get_shipping_postcode() . ' ' . $order->get_shipping_city() ) )
			: array( $order->get_billing_address_1(), $order->get_billing_address_2(), trim( $order->get_billing_postcode() . ' ' . $order->get_billing_city() ) );
		return implode( ', ', array_filter( array_map( 'trim', $parts ) ) );
	}

	/**
	 * wa.me click-to-chat link with a prefilled message.
	 *
	 * @param string $phone International number without "+".
	 * @param string $text  Message.
	 * @return string
	 */
	public static function wa_link( $phone, $text ) {
		return 'https://wa.me/' . rawurlencode( $phone ) . '?text=' . rawurlencode( $text );
	}
}
