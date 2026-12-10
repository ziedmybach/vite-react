<?php
define('ABSPATH','/'); $opts=[]; $remote=[];
function get_option($k,$d=false){global $opts;return $opts[$k]??$d;}
function wp_parse_args($a,$d){return array_merge($d,$a);}
function apply_filters($h,$v){return $v;}
function wp_strip_all_tags($s){return strip_tags($s);}
function wc_price($a,$o=[]){return number_format((float)$a,2,',',' ').'&nbsp;&euro;';}
function wc_format_datetime($d,$f){return '01/12/2026 10:00';}
function get_bloginfo($k){return 'Full Market Cannes';}
function wp_specialchars_decode($s){return $s;}
function wp_json_encode($d){return json_encode($d,JSON_UNESCAPED_UNICODE);}
function is_wp_error($x){return false;}
function wp_remote_post($u,$a){global $remote;$remote[]=[$u,$a];return ['code'=>200,'body'=>'{"messages":[{"id":"wamid.TEST"}]}'];}
function wp_remote_retrieve_response_code($r){return $r['code'];}
function wp_remote_retrieve_body($r){return $r['body'];}
function wc_get_logger(){return new class{function log(...$a){}};}
function WC(){return (object)['countries'=>new class{function get_country_calling_code($c){return ['FR'=>'+33','BE'=>'+32','TN'=>'+216'][$c]??'';}}];}
class Item{function __construct(public $n,public $q,public $t){} function get_name(){return $this->n;} function get_quantity(){return $this->q;}}
class WC_Order{ function get_items(){return [new Item('Coca-Cola Original (1,5L)',2,9.98),new Item('Red Bull Energy Drink Original (250ml)',3,11.97)];}
 function get_line_total($i,$t){return $i->t;} function get_fees(){return [];}
 function get_shipping_phone(){return '';} function get_billing_phone(){return '06 12 34 56 78';}
 function get_shipping_method(){return 'Livraison Cannes';} function get_shipping_total(){return 5;} function get_shipping_tax(){return 0;}
 function get_order_number(){return '7801';} function get_date_created(){return 1;} function get_billing_first_name(){return 'Sarah';} function get_shipping_first_name(){return '';}
 function get_formatted_billing_full_name(){return 'Sarah Martin';} function get_billing_email(){return 's@example.com';} function get_subtotal(){return 21.95;} function get_total(){return 26.95;}
 function get_payment_method_title(){return 'Paiement à la livraison';} function get_customer_note(){return '';} function get_view_order_url(){return 'https://x/view';} function get_edit_order_url(){return 'https://x/edit';}
 function get_currency(){return 'EUR';} function has_shipping_address(){return true;} function get_shipping_address_1(){return '12 rue d\'Antibes';} function get_shipping_address_2(){return '';}
 function get_shipping_postcode(){return '06400';} function get_shipping_city(){return 'Cannes';} function get_shipping_country(){return 'FR';} function get_billing_country(){return 'FR';} }
define('FMC_WA_OPTION','fmc_wa_settings');
$P=$argv[1];
require "$P/includes/class-fmc-wa-settings.php"; require "$P/includes/class-fmc-wa-message.php"; require "$P/includes/class-fmc-wa-sender.php";
$fail=0; function ok($c,$m){global $fail; echo ($c?'PASS ':'FAIL ').$m."\n"; if(!$c)$fail++;}
// phones
ok(FMC_WA_Settings::normalize_phone('06 12 34 56 78')==='33612345678','06 FR');
ok(FMC_WA_Settings::normalize_phone('+33 6 12 34 56 78')==='33612345678','+33');
ok(FMC_WA_Settings::normalize_phone('0033612345678')==='33612345678','0033');
ok(FMC_WA_Settings::normalize_phone('33612345678')==='33612345678','33 sans +');
ok(FMC_WA_Settings::normalize_phone('0470 12 34 56','BE')==='32470123456','BE');
ok(FMC_WA_Settings::normalize_phone('22 123 456','TN')==='21622123456','TN');
ok(FMC_WA_Settings::normalize_phone('abc')==='','invalide');
$opts['fmc_wa_settings']=['vendor_phones'=>'07 44 47 08 02, +33 6 00 00 00 01;07 44 47 08 02'];
ok(FMC_WA_Settings::vendor_phones()===['33744470802','33600000001'],'vendeurs dédoublonnés');
// message
$o=new WC_Order; $m=FMC_WA_Message::render(FMC_WA_Settings::get('msg_vendor'),$o);
echo "---- vendeur ----\n$m\n"; ok(strpos($m,'2 × Coca-Cola')!==false && strpos($m,'26,95')!==false && strpos($m,'📝')===false,'message vendeur');
echo "---- client ----\n".FMC_WA_Message::render(FMC_WA_Settings::get('msg_customer'),$o)."\n";
$p=FMC_WA_Message::template_params($o); ok(count($p)===5 && strpos(implode('',$p),"\n")===false,'params modèle sans retour ligne');
echo FMC_WA_Message::wa_link('33744470802','Bonjour & merci')."\n";
// cloud send
$opts['fmc_wa_settings']+=['provider'=>'cloud','cloud_token'=>'T','cloud_phone_id'=>'123'];
$r=FMC_WA_Sender::send('33612345678','hello','confirmation_commande',$p,'customer'); ok($r['ok'],'cloud ok: '.$r['message']);
$b=json_decode($remote[0][1]['body'],true); ok($remote[0][0]==='https://graph.facebook.com/v21.0/123/messages' && $b['template']['components'][0]['parameters'][1]['text']==='7801','payload modèle');
$opts['fmc_wa_settings']['provider']='callmebot'; $r=FMC_WA_Sender::send('33612345678','x','',[],'customer'); ok(!$r['ok'],'callmebot refuse client');
exit($fail?1:0);
