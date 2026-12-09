<?php
/**
 * Plugin Name:       FMC WhatsApp Commandes
 * Description:       Envoie chaque commande WooCommerce sur WhatsApp au client et au vendeur (WhatsApp Cloud API officielle, CallMeBot pour le vendeur, ou liens wa.me sans API).
 * Version:           1.0.0
 * Author:            Full Market Cannes
 * Text Domain:       fmc-whatsapp
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   11.2
 *
 * @package FMC_WhatsApp
 */

defined( 'ABSPATH' ) || exit;

define( 'FMC_WA_VERSION', '1.0.0' );
define( 'FMC_WA_FILE', __FILE__ );
define( 'FMC_WA_DIR', plugin_dir_path( __FILE__ ) );
define( 'FMC_WA_OPTION', 'fmc_wa_settings' );
define( 'FMC_WA_ASYNC_HOOK', 'fmc_wa_send_order_async' );

// Compatibilité HPOS (stockage des commandes haute performance).
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><strong>FMC WhatsApp Commandes</strong> nécessite WooCommerce.</p></div>';
		} );
		return;
	}
	require_once FMC_WA_DIR . 'includes/class-fmc-wa-settings.php';
	require_once FMC_WA_DIR . 'includes/class-fmc-wa-message.php';
	require_once FMC_WA_DIR . 'includes/class-fmc-wa-sender.php';
	require_once FMC_WA_DIR . 'includes/class-fmc-wa-orders.php';
	require_once FMC_WA_DIR . 'includes/class-fmc-wa-admin.php';

	FMC_WA_Orders::init();
	if ( is_admin() ) {
		FMC_WA_Admin::init();
	}
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( FMC_WA_OPTION ) ) {
		require_once FMC_WA_DIR . 'includes/class-fmc-wa-settings.php';
		add_option( FMC_WA_OPTION, FMC_WA_Settings::defaults() );
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=fmc-whatsapp' ) ) . '">Réglages</a>' );
	return $links;
} );
