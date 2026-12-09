<?php
/**
 * Plugin Name:       Commandly – Instant Order Messages for WooCommerce
 * Plugin URI:        https://marketingduweb.fr/commandly/
 * Description:       Send every WooCommerce order to WhatsApp: the store owner and the customer get a message instantly (WhatsApp Cloud API, CallMeBot or click-to-chat links).
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Marketing du Web
 * Author URI:        https://marketingduweb.fr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       commandly
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   11.2
 *
 * @package Commandly
 */

defined( 'ABSPATH' ) || exit;

define( 'COMMANDLY_VERSION', '1.0.0' );
define( 'COMMANDLY_FILE', __FILE__ );
define( 'COMMANDLY_DIR', plugin_dir_path( __FILE__ ) );
define( 'COMMANDLY_URL', plugin_dir_url( __FILE__ ) );
define( 'COMMANDLY_OPTION', 'commandly_settings' );
define( 'COMMANDLY_ASYNC_HOOK', 'commandly_send_order_async' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Bundled translations for sites that install the zip directly (WordPress.org translations take over when available).
add_action( 'init', function () {
	$mo = COMMANDLY_DIR . 'languages/commandly-' . determine_locale() . '.mo';
	if ( file_exists( $mo ) ) {
		load_textdomain( 'commandly', $mo );
	}
}, 1 );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Commandly requires WooCommerce to be installed and active.', 'commandly' ) . '</p></div>';
		} );
		return;
	}
	require_once COMMANDLY_DIR . 'includes/class-commandly-settings.php';
	require_once COMMANDLY_DIR . 'includes/class-commandly-message.php';
	require_once COMMANDLY_DIR . 'includes/class-commandly-sender.php';
	require_once COMMANDLY_DIR . 'includes/class-commandly-orders.php';
	require_once COMMANDLY_DIR . 'includes/class-commandly-admin.php';

	Commandly_Orders::init();
	if ( is_admin() ) {
		Commandly_Admin::init();
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=commandly' ) ) . '">' . esc_html__( 'Settings', 'commandly' ) . '</a>' );
	return $links;
} );
