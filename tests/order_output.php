<?php
// Render the actual print templates with hostile customer data, without a DB.
class functions {
    public static function escape_html($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    public static function escape_attr($value) { return self::escape_html($value); }
    public static function escape_js($value) { return addslashes($value); }
    public static function draw_fonticon($value) { return ''; }
}
class language { public static $selected = ['raw_date'=>'d/m/Y']; public static function translate($code,$default) { return $default; } }
class settings { public static function get($key) { return ''; } }
class document { public static function link($path='') { return '/'.$path; } public static function ilink($path='') { return '/'.$path; } }
class currency { public static function format($value,...$unused) { return number_format($value,2); } public static function format_html($value,...$unused) { return self::format($value); } }
class reference { public static function country($code) { return new class { public function format_address($data) { return $data['address1'] ?? ''; } }; } }
$payload='<img src=x onerror="window.__audit_xss=true">';
$customer=['country_code'=>'GB','email'=>$payload,'phone'=>$payload,'tax_id'=>$payload,'address1'=>$payload,'shipping_address'=>['country_code'=>'GB','phone'=>$payload,'address1'=>$payload]];
$order=['id'=>999,'date_created'=>'2026-11-07','customer'=>$customer,'weight_total'=>0,'weight_class'=>'kg','shipping_option'=>['name'=>$payload],'shipping_tracking_id'=>$payload,'payment_option'=>['name'=>$payload],'payment_transaction_id'=>$payload,'items'=>[['quantity'=>1,'sku'=>$payload,'name'=>$payload,'price'=>140,'tax'=>28,'options'=>[$payload=>[$payload], 'note'=>$payload]]],'order_total'=>[['title'=>$payload,'value'=>140,'tax'=>28]],'tax_total'=>28,'display_prices_including_tax'=>true,'currency_code'=>'GBP','currency_value'=>1,'payment_due'=>168,'comments'=>[['text'=>$payload,'date_created'=>'2026-11-07']]];
$order['comments'][]=['text'=>'HIDDEN_AUDIT_NOTE','date_created'=>'2026-11-07','hidden'=>1];
$paper_size='A4';$text_direction='ltr';$within_withdrawal_period=false;$comments=array_filter($order['comments'],fn($comment)=>empty($comment['hidden']));
foreach (['default.catalog'] as $theme) foreach (['printable_order_copy','printable_packing_slip'] as $template) {
    ob_start();require __DIR__.'/../public_html/includes/templates/'.$theme.'/pages/'.$template.'.inc.php';$html=ob_get_clean();
    if (str_contains($html,'HIDDEN_AUDIT_NOTE')) throw new RuntimeException('Hidden staff comment was exposed');
    if (str_contains($html,$payload)) { fwrite(STDERR,"FAIL $template renders executable customer markup\n");exit(1); }
    if (!str_contains($html,functions::escape_html($payload))) throw new RuntimeException('Payload was not rendered as text');
    echo "PASS $theme/$template escapes customer fields, options and comments\n";
}
