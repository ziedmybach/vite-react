<?php
$fail=0; $ok=function($c,$m)use(&$fail){echo ($c?'PASS ':'FAIL ').$m."\n"; if(!$c)$fail++;};
foreach ( as_get_scheduled_actions( array( 'hook' => 'commandly_send_form_async', 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' ) as $i ) { ActionScheduler::runner()->process_action( $i ); }
$c = get_option( 'commandly_test_capture', array() );
$b = json_decode( end( $c )['body'], true )['text']['body'] ?? '';
$ok( false !== strpos( $b, 'Nouveau message' ) && false !== strpos( $b, 'Ahmed Ben Ali' ) && false !== strpos( $b, 'Demande de devis' ), 'Contact Form 7 réel → WhatsApp (FR)' );
$ok( false === strpos( $b, 'rest_route' ) && false === strpos( $b, 'wp-json' ), 'pas d\'URL technique' );
echo $b, "\n----\n";
delete_option( 'commandly_test_capture' );
// Simulated hooks for other form plugins (same signatures as the real plugins).
Commandly_Forms::wpforms( array( array( 'name' => 'Nom', 'value' => 'Leila' ), array( 'name' => 'Téléphone', 'value' => '22 123 456' ), array( 'name' => 'Message', 'value' => 'Rappel svp' ) ), array(), array( 'settings' => array( 'form_title' => 'Devis WPForms' ) ), 5 );
$gf_field = new class { public $type = 'text'; public $label = 'Société'; public $id = 1; function get_value_export( $e ) { return $e['1']; } };
Commandly_Forms::gravity( array( '1' => 'ACME', 'source_url' => 'https://exemple.tn/devis/' ), array( 'title' => 'Gravity devis', 'fields' => array( $gf_field ) ) );
$rec = new class { function get( $k ) { return 'fields' === $k ? array( 'name' => array( 'title' => 'Nom', 'value' => 'Karim' ), 'tel' => array( 'title' => 'Mobile', 'value' => '+216 98 000 111' ) ) : array( 'page_url' => array( 'value' => 'https://exemple.tn/contact/' ) ); } function get_form_settings( $k ) { return 'Elementor contact'; } };
Commandly_Forms::elementor( $rec, null );
Commandly_Forms::fluent( 9, array( 'names' => 'Sami', '_token' => 'x', 'message' => 'Hello' ), (object) array( 'title' => 'Fluent contact' ) );
Commandly_Forms::ninja( array( 'settings' => array( 'title' => 'Ninja contact' ), 'fields' => array( array( 'type' => 'textbox', 'label' => 'Nom', 'value' => 'Nour' ), array( 'type' => 'submit', 'label' => 'Envoyer', 'value' => '' ), array( 'type' => 'recaptcha', 'label' => 'captcha', 'value' => 'tok' ) ) ) );
Commandly_Forms::handle( 'Newsletter', array( 'Email' => 'a@b.tn' ) ); // excluded below
foreach ( as_get_scheduled_actions( array( 'hook' => 'commandly_send_form_async', 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' ) as $i ) { ActionScheduler::runner()->process_action( $i ); }
$c = get_option( 'commandly_test_capture', array() );
$bodies = array_map( function ( $x ) { return json_decode( $x['body'], true )['text']['body'] ?? ''; }, $c );
$all = implode( "\n#####\n", $bodies );
foreach ( array( 'Devis WPForms', 'Gravity devis', 'Elementor contact', 'Fluent contact', 'Ninja contact' ) as $f ) { $ok( false !== strpos( $all, $f ), "intégration : $f" ); }
$ok( false !== strpos( $all, 'https://wa.me/21622123456' ), 'lien « répondre sur WhatsApp » (numéro tunisien détecté)' );
$ok( false === strpos( $all, 'captcha' ) && false === strpos( $all, '_token' ), 'champs techniques exclus' );
echo count( $bodies ), " messages\n";
echo $fail ? "ECHECS: $fail\n" : "TOUS LES TESTS FORMULAIRES OK\n";
