<?php
/**
 * Contact form integrations: every successful submission is sent to the site owner on WhatsApp.
 *
 * Supported: Contact Form 7, WPForms, Gravity Forms, Elementor Pro forms, Fluent Forms, Ninja Forms.
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

class Commandly_Forms {

	const ASYNC_HOOK = 'commandly_send_form_async';

	public static function init() {
		add_action( 'wpcf7_mail_sent', array( __CLASS__, 'cf7' ) );
		add_action( 'wpforms_process_complete', array( __CLASS__, 'wpforms' ), 10, 4 );
		add_action( 'gform_after_submission', array( __CLASS__, 'gravity' ), 10, 2 );
		add_action( 'elementor_pro/forms/new_record', array( __CLASS__, 'elementor' ), 10, 2 );
		add_action( 'fluentform/submission_inserted', array( __CLASS__, 'fluent' ), 10, 3 );
		add_action( 'ninja_forms_after_submission', array( __CLASS__, 'ninja' ) );
		add_action( self::ASYNC_HOOK, array( __CLASS__, 'run_async' ) );
	}

	/**
	 * Form plugins detected on this site.
	 *
	 * @return string[]
	 */
	public static function detected() {
		$list = array();
		if ( defined( 'WPCF7_VERSION' ) ) {
			$list[] = 'Contact Form 7';
		}
		if ( function_exists( 'wpforms' ) ) {
			$list[] = 'WPForms';
		}
		if ( class_exists( 'GFForms' ) ) {
			$list[] = 'Gravity Forms';
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$list[] = 'Elementor Pro';
		}
		if ( defined( 'FLUENTFORM' ) || defined( 'FLUENTFORM_VERSION' ) ) {
			$list[] = 'Fluent Forms';
		}
		if ( class_exists( 'Ninja_Forms' ) ) {
			$list[] = 'Ninja Forms';
		}
		return $list;
	}

	/* ---------- Integrations: each builds a list of [label => value] ---------- */

	public static function cf7( $contact_form ) {
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}
		$fields = array();
		foreach ( (array) $submission->get_posted_data() as $name => $value ) {
			if ( 0 === strpos( (string) $name, '_' ) ) {
				continue;
			}
			$fields[ self::label_from_name( $name ) ] = $value;
		}
		self::handle( $contact_form->title(), $fields, $submission->get_meta( 'url' ) );
	}

	public static function wpforms( $fields, $entry, $form_data, $entry_id = 0 ) {
		$out = array();
		foreach ( (array) $fields as $field ) {
			if ( isset( $field['name'], $field['value'] ) && '' !== $field['name'] ) {
				$out[ $field['name'] ] = $field['value'];
			}
		}
		$title = isset( $form_data['settings']['form_title'] ) ? $form_data['settings']['form_title'] : 'WPForms';
		self::handle( $title, $out, wp_get_referer() );
	}

	public static function gravity( $entry, $form ) {
		$out = array();
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			if ( in_array( $field->type, array( 'html', 'section', 'page', 'captcha' ), true ) ) {
				continue;
			}
			$value = is_callable( array( $field, 'get_value_export' ) ) ? $field->get_value_export( $entry ) : ( $entry[ (string) $field->id ] ?? '' );
			$out[ $field->label ] = $value;
		}
		self::handle( $form['title'] ?? 'Gravity Forms', $out, $entry['source_url'] ?? '' );
	}

	public static function elementor( $record, $handler ) {
		$out = array();
		foreach ( (array) $record->get( 'fields' ) as $id => $field ) {
			$label         = ! empty( $field['title'] ) ? $field['title'] : self::label_from_name( $id );
			$out[ $label ] = $field['value'] ?? '';
		}
		$meta = (array) $record->get( 'meta' );
		self::handle( $record->get_form_settings( 'form_name' ), $out, $meta['page_url']['value'] ?? '' );
	}

	public static function fluent( $entry_id, $form_data, $form ) {
		$out = array();
		foreach ( (array) $form_data as $name => $value ) {
			if ( 0 === strpos( (string) $name, '_' ) || in_array( $name, array( '__fluent_form_embded_post_id' ), true ) ) {
				continue;
			}
			$out[ self::label_from_name( $name ) ] = $value;
		}
		self::handle( is_object( $form ) && isset( $form->title ) ? $form->title : 'Fluent Forms', $out, wp_get_referer() );
	}

	public static function ninja( $form_data ) {
		$out = array();
		foreach ( (array) ( $form_data['fields'] ?? array() ) as $field ) {
			if ( in_array( $field['type'] ?? '', array( 'submit', 'html', 'hr', 'recaptcha' ), true ) ) {
				continue;
			}
			$out[ $field['label'] ?? ( $field['key'] ?? '' ) ] = $field['value'] ?? '';
		}
		self::handle( $form_data['settings']['title'] ?? 'Ninja Forms', $out, wp_get_referer() );
	}

	/* ---------- Common handling ---------- */

	/**
	 * Builds the message and sends it (in the background when Action Scheduler is available).
	 *
	 * @param string $form_name Form title.
	 * @param array  $fields    Label => value.
	 * @param string $page_url  Page where the form was sent.
	 */
	public static function handle( $form_name, $fields, $page_url = '' ) {
		if ( ! Commandly_Settings::is_on( 'enabled' ) || ! Commandly_Settings::is_on( 'forms_enabled' ) ) {
			return;
		}
		$form_name = wp_strip_all_tags( (string) $form_name );
		if ( self::is_excluded( $form_name ) ) {
			return;
		}
		$page_url = (string) $page_url;
		if ( false !== strpos( $page_url, 'wp-json' ) || false !== strpos( $page_url, 'rest_route' ) || false !== strpos( $page_url, 'admin-ajax' ) ) {
			$page_url = '';
		}
		$payload = array(
			'form'   => $form_name,
			'fields' => self::clean_fields( $fields ),
			'url'    => esc_url_raw( $page_url ),
			'date'   => current_time( 'mysql' ),
		);
		$payload = apply_filters( 'commandly_form_payload', $payload );
		if ( ! $payload ) {
			return;
		}
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::ASYNC_HOOK, array( 'payload' => $payload ), 'commandly' );
		} else {
			self::run_async( $payload );
		}
	}

	/**
	 * Sends a form notification to the owner number(s).
	 *
	 * @param array $payload Form data.
	 * @return array Results.
	 */
	public static function run_async( $payload ) {
		$vars    = self::vars( $payload );
		$text    = Commandly_Message::fill( Commandly_Settings::get( 'msg_form' ), $vars );
		$params  = array( $vars['{form_name}'], $vars['{fields_inline}'] );
		$vendors = Commandly_Settings::vendor_phones();
		if ( 'callmebot' === Commandly_Settings::get( 'provider' ) ) {
			$vendors = array_slice( $vendors, 0, 1 );
		}
		$results = array();
		if ( 'none' === Commandly_Settings::get( 'provider' ) ) {
			return $results;
		}
		foreach ( $vendors as $phone ) {
			$results[] = Commandly_Sender::send( $phone, $text, Commandly_Settings::get( 'cloud_tpl_form' ), $params, 'vendor' );
		}
		return $results;
	}

	/**
	 * Placeholder values for a form message.
	 *
	 * @param array $payload Form data.
	 * @return array
	 */
	public static function vars( $payload ) {
		$lines  = array();
		$inline = array();
		$phone  = '';
		$email  = '';
		foreach ( (array) $payload['fields'] as $label => $value ) {
			$lines[]  = '• *' . $label . '* : ' . $value;
			$inline[] = $label . ': ' . $value;
			if ( ! $phone && preg_match( '/phone|t[eé]l|mobile|whats|gsm|portable|num[eé]ro/iu', $label ) ) {
				$phone = Commandly_Settings::normalize_phone( $value );
			}
			if ( ! $email && is_email( $value ) ) {
				$email = $value;
			}
		}
		$reply = $phone ? sprintf( /* translators: %s: wa.me link. */ __( 'Reply on WhatsApp: %s', 'commandly' ), 'https://wa.me/' . $phone ) : '—';
		return array(
			'{form_name}'     => $payload['form'],
			'{fields}'        => implode( "\n", $lines ),
			'{fields_inline}' => mb_substr( preg_replace( '/\s+/u', ' ', implode( ' | ', $inline ) ), 0, 900 ),
			'{page_url}'      => $payload['url'] ? $payload['url'] : '—',
			'{reply_link}'    => $reply,
			'{visitor_phone}' => $phone ? '+' . $phone : '—',
			'{visitor_email}' => $email ? $email : '—',
			'{date}'          => $payload['date'],
			'{site_name}'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);
	}

	protected static function clean_fields( $fields ) {
		$out = array();
		foreach ( (array) $fields as $label => $value ) {
			if ( is_array( $value ) ) {
				$value = implode( ', ', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
			}
			$value = trim( wp_strip_all_tags( (string) $value ) );
			$label = trim( wp_strip_all_tags( (string) $label ) );
			if ( '' === $value || '' === $label ) {
				continue;
			}
			if ( preg_match( '/captcha|recaptcha|turnstile|honeypot|password|mot de passe/i', $label ) ) {
				continue;
			}
			$out[ mb_substr( $label, 0, 80 ) ] = mb_substr( $value, 0, 1500 );
		}
		return $out;
	}

	protected static function label_from_name( $name ) {
		$name = preg_replace( '/^(your|form|field)[-_]/i', '', (string) $name );
		return ucfirst( trim( str_replace( array( '-', '_' ), ' ', $name ) ) );
	}

	protected static function is_excluded( $form_name ) {
		$list = array_filter( array_map( 'trim', explode( ',', (string) Commandly_Settings::get( 'forms_exclude' ) ) ) );
		foreach ( $list as $item ) {
			if ( 0 === strcasecmp( $item, $form_name ) ) {
				return true;
			}
		}
		return false;
	}
}
