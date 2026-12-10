<?php
$captured = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$captured ) {
	if ( false !== strpos( $url, 'graph.facebook.com' ) || false !== strpos( $url, 'callmebot' ) ) {
		$captured[] = array( $url, $args['body'] ?? '' );
		return array( 'headers' => array(), 'body' => '{"messages":[{"id":"wamid.E2E' . count( $captured ) . '"}]}', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
	}
	return $pre;
}, 10, 3 );
$fail = 0; $ok = function ( $c, $m ) use ( &$fail ) { echo ( $c ? 'PASS ' : 'FAIL ' ) . $m . "\n"; if ( ! $c ) { $fail++; } };

delete_option( 'commandly_settings' );
// Defaults are French on a fr_FR site.
$s = Commandly_Settings::all();
$ok( false !== strpos( $s['msg_customer'], 'Merci pour votre commande' ), 'messages par défaut en français : ' . substr( $s['msg_customer'], 0, 40 ) );
$ok( '33' === $s['country_code'], 'indicatif deviné depuis le pays de la boutique : ' . $s['country_code'] );

update_option( 'commandly_settings', array_merge( $s, array( 'provider' => 'cloud', 'cloud_token' => 'TEST', 'cloud_phone_id' => '999', 'vendor_phones' => '+33 6 00 00 00 01', 'cloud_tpl_customer' => 'order_confirmation' ) ) );

$p = new WC_Product_Simple(); $p->set_name( 'Coca-Cola (1,5L)' ); $p->set_regular_price( '4.99' ); $p->save();
$order = wc_create_order();
$order->add_product( $p, 2 );
$order->set_billing_first_name( 'Sarah' ); $order->set_billing_last_name( 'Martin' );
$order->set_billing_phone( '06 12 34 56 78' ); $order->set_billing_country( 'FR' );
$order->set_billing_address_1( '12 rue d\'Antibes' ); $order->set_billing_postcode( '06400' ); $order->set_billing_city( 'Cannes' );
$order->set_payment_method( 'cod' ); $order->set_payment_method_title( 'Paiement à la livraison' );
$order->calculate_totals(); $order->save();
$order->update_status( 'processing' );

// Run the async queue.
$ids = as_get_scheduled_actions( array( 'hook' => COMMANDLY_ASYNC_HOOK, 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' );
$ok( 1 === count( $ids ), 'tâche de fond planifiée (1)' );
foreach ( $ids as $id ) { ActionScheduler::runner()->process_action( $id ); }

$ok( 2 === count( $captured ), 'deux messages envoyés (vendeur + client) : ' . count( $captured ) );
$vendor   = json_decode( $captured[0][1], true );
$customer = json_decode( $captured[1][1], true );
$ok( '33600000001' === $vendor['to'] && false !== strpos( $vendor['text']['body'], 'Nouvelle commande' ) && false !== strpos( $vendor['text']['body'], '2 × Coca-Cola' ), 'message vendeur (texte FR)' );
$ok( '33612345678' === $customer['to'] && 'order_confirmation' === $customer['template']['name'] && 'Sarah' === $customer['template']['components'][0]['parameters'][0]['text'], 'message client (modèle, paramètres)' );

$order  = wc_get_order( $order->get_id() );
$notes  = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
$wanote = array_values( array_filter( $notes, function ( $n ) { return 0 === strpos( $n->content, 'WhatsApp' ); } ) );
$ok( $wanote && false !== strpos( $wanote[0]->content, '✅' ), 'note de commande : ' . str_replace( "\n", ' | ', $wanote[0]->content ?? '' ) );

// Only once.
$order->update_status( 'on-hold' ); $order->update_status( 'processing' );
$ok( 0 === count( as_get_scheduled_actions( array( 'hook' => COMMANDLY_ASYNC_HOOK, 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' ) ), 'pas de double envoi' );

// Completed -> on its way.
$order->update_status( 'completed' );
foreach ( as_get_scheduled_actions( array( 'hook' => COMMANDLY_ASYNC_HOOK, 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' ) as $id ) { ActionScheduler::runner()->process_action( $id ); }
$last = json_decode( end( $captured )[1], true );
$ok( 3 === count( $captured ) && false !== strpos( $last['text']['body'], 'est en route' ), 'message « commande en route »' );

// Thank-you button.
ob_start(); Commandly_Orders::thankyou_button( $order->get_id() ); $html = ob_get_clean();
$ok( false !== strpos( $html, 'https://wa.me/33600000001?text=' ) && false !== strpos( $html, 'Envoyer ma commande sur WhatsApp' ), 'bouton page Commande reçue (FR)' );

// Sanitize keeps secret when empty.
$clean = Commandly_Settings::sanitize( array( 'provider' => 'cloud', 'cloud_token' => '' ) );
$ok( 'TEST' === $clean['cloud_token'], 'jeton conservé si champ vide' );
echo $fail ? "ECHECS: $fail\n" : "TOUS LES TESTS OK\n";
