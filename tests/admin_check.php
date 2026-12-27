<?php
/** Checks saving, fixes, upgrade and AI use. Run after fixtures.php: wp eval-file tests/admin_check.php (throwaway site, NSOL_SEO_LAB=1). */
if (getenv('NSOL_SEO_LAB') !== '1') { fwrite(STDERR, "Set NSOL_SEO_LAB=1, on a throwaway site only.\n"); exit(1); }
$bad = 0; $n = 0;
$ok = function ($name, $cond, $got = null) use (&$bad, &$n) { $n++; if (!$cond) { $bad++; echo "FAIL $name: " . wp_json_encode($got) . "\n"; } };
global $wpdb; $lab = get_option('nsol_seo_lab'); wp_set_current_user(1);
$S = 'NSOL_SEO_Shop_Settings';

// AI: opening an editor must not call it.
$calls = 0;
add_filter('pre_http_request', function ($p, $a, $url) use (&$calls) { if (strpos($url, 'openai') === false) return $p; $calls++; return ['response' => ['code' => 200], 'body' => '{"choices":[{"message":{"content":"AI TEXT"}}]}', 'headers' => []]; }, 1, 3);
update_option('nsol_seo_settings', ['openai_api_key' => 'lab-not-a-key']);
$box = new NSOL_SEO_Meta_Boxes();
ob_start(); $box->render_meta_box(get_post($lab['posts']['simple'])); $html = ob_get_clean();
$ok('editor makes no AI call', $calls === 0, $calls);
$ok('editor shows automatic text', strpos($html, 'placeholder="Sitara &quot;3 Piece&quot; &amp; Shawl | Lab &amp; Shop"') !== false);
$ok('no heading box on products', strpos($html, 'nsol_seo_heading') === false);
ob_start(); $box->render_meta_box(get_post(wc_get_page_id('shop'))); $ok('heading box on the shop page', strpos(ob_get_clean(), 'nsol_seo_heading') !== false);

// Fixes: nothing dangerous.
$before = [get_option('blogname'), get_option('permalink_structure')];
$post = $lab['posts']['about']; update_post_meta($post, '_yoast_wpseo_metadesc', 'KEEP'); update_post_meta($post, 'rank_math_description', 'KEEP');
$auditor = new NSOL_SEO_Auditor(); $table = $wpdb->prefix . NSOL_SEO_TABLE_SUGGESTIONS; $fixer = new NSOL_SEO_Auto_Fixer(); $texts = '';
foreach (['meta' => 'Missing title tag', 'permalinks' => 'P', 'sitemap' => 'S', 'security' => 'X', 'performance' => 'F', 'images' => 'I', 'other' => 'O'] as $type => $title) {
    $auditor->add_suggestion($type, 'high', $title, 'd', 'c', 's', 'f', true);
    $row = $wpdb->get_row("SELECT * FROM $table ORDER BY id DESC LIMIT 1");
    $ok("$type has no Auto-Fix button", $row->type === $type && !$row->auto_fixable, $row);
    $r = $fixer->fix($row->id); $ok("$type gives advice", is_wp_error($r)); $texts .= $r->get_error_message();
}
$ok('site name and addresses unchanged', $before === [get_option('blogname'), get_option('permalink_structure')]);
$ok('saved descriptions unchanged', get_post_meta($post, '_yoast_wpseo_metadesc', true) . get_post_meta($post, 'rank_math_description', true) === 'KEEPKEEP');
$ok('no AI call from fixes', $calls === 0, $calls);
$ok('no third-party advice', !preg_match('/yoast|rank math|really simple|caching plugin/i', $texts), $texts);
$auditor->add_suggestion('robots', 'high', 'R', 'd', 'c', 's', 'f', true); $id = $wpdb->insert_id;
$file = ABSPATH . 'robots.txt';
if (!file_exists($file)) {
    $ok('no file: advice only', is_wp_error($fixer->fix($id)));
    file_put_contents($file, "User-agent: *\nDisallow: /own/\n"); $r = $fixer->fix($id);
    $ok('own robots.txt is kept', is_wp_error($r) && file_exists($file)); wp_delete_file($file);
    file_put_contents($file, "User-agent: *\nAllow: /\n\nSitemap: " . home_url('/sitemap.xml') . "\n");
    $ok('robots.txt from 1.0.0 is removed', $fixer->fix($id) === true && !file_exists($file)); if (file_exists($file)) wp_delete_file($file);
}

// Upgrade and roles.
$wpdb->query("UPDATE $table SET auto_fixable = 1"); update_option('nsol_seo_version', '1.0.0'); remove_role('seo_viewer');
do_action('init');
$ok('upgrade runs once', get_option('nsol_seo_version') === NSOL_SEO_VERSION && get_role('seo_viewer') && !$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE auto_fixable = 1 AND type <> 'robots'"));
remove_role('seo_viewer'); do_action('init'); $ok('roles are not set up again', !get_role('seo_viewer')); NSOL_SEO_Roles::add_roles();

// Category box.
$t = $lab['terms']['cat']; $_POST = wp_slash(['nsol_seo_term_nonce' => 'wrong', 'nsol_seo_title' => 'x']);
(new NSOL_SEO_Term_Fields())->save($t); $ok('bad token is refused', get_term_meta($t, '_nsol_seo_title', true) === '');
$_POST = wp_slash(['nsol_seo_term_nonce' => wp_create_nonce('nsol_seo_term_' . $t), 'nsol_seo_title' => 'It\'s "x" \\ <b>y</b>', 'nsol_seo_description' => 'D', 'nsol_seo_heading' => 'H', 'nsol_seo_noindex' => '1']);
wp_set_current_user(0); (new NSOL_SEO_Term_Fields())->save($t); $ok('visitor is refused', get_term_meta($t, '_nsol_seo_title', true) === ''); wp_set_current_user(1);
$_POST['nsol_seo_term_nonce'] = wp_create_nonce('nsol_seo_term_' . $t); (new NSOL_SEO_Term_Fields())->save($t);
$ok('category text is saved as typed', get_term_meta($t, '_nsol_seo_title', true) === 'It\'s "x" \\ y', get_term_meta($t, '_nsol_seo_title', true));
$_POST = ['nsol_seo_term_nonce' => $_POST['nsol_seo_term_nonce']]; (new NSOL_SEO_Term_Fields())->save($t);
$ok('emptied box is cleared', !metadata_exists('term', $t, '_nsol_seo_title') && !metadata_exists('term', $t, '_nsol_seo_noindex')); $_POST = [];

// Settings.
$c = $S::sanitize(['delivery_fee' => '1,250', 'free_over' => 'abc', 'delivery_min' => '9', 'delivery_max' => '4', 'country' => 'pk', 'title_product' => '', 'refund_type' => 'hack', 'brand' => '<script>x</script>B', 'return_days' => '-3', 'logo' => 'javascript:alert(1)']);
$ok('settings are cleaned', [$c['delivery_fee'], $c['free_over'], $c['delivery_min'], $c['delivery_max'], $c['country'], $c['title_product'], $c['refund_type'], $c['brand'], $c['return_days'], $c['logo'], $c['hide_search']] === ['1250', '', '4', '9', 'PK', '{name} | {shop}', 'refund', 'B', '', '', 0], $c);
$saved = get_option('nsol_seo_shop'); delete_option('nsol_seo_shop');
$p = ['type' => 'product', 'id' => $lab['posts']['simple'], 'term' => null];
$ok('no facts: no empty words', strpos(NSOL_SEO_Page::description($p), 'Delivery') === false && NSOL_SEO_Page::description($p) !== '', NSOL_SEO_Page::description($p));
$d = (new NSOL_SEO_Schema())->product(['offers' => [['@type' => 'Offer', 'price' => '10']]], wc_get_product($lab['posts']['simple']));
$ok('no facts: no delivery, returns or brand claimed', !isset($d['offers'][0]['shippingDetails'], $d['brand']) && !isset($d['offers'][0]['hasMerchantReturnPolicy']) && !isset($d['offers'][0]['shippingDetails']) && !isset($d['brand']), $d);
update_option('nsol_seo_shop', $saved); update_option('nsol_seo_settings', []);

// Head merging.
$m = NSOL_SEO_Head::merge("<meta name='robots' content='max-image-preview:large' />\n<META NAME=\"Description\" CONTENT='a > b'><link rel=canonical href=x><!-- <meta name=\"description\" content=\"c\"> --><link rel='stylesheet' href='s.css'><meta name=\"viewport\" content=\"v\">", "<meta name=\"description\" content=\"new\" />\n");
$ok('head merge', substr_count($m, 'escription') === 2 && strpos($m, 'stylesheet') && strpos($m, 'viewport') && strpos($m, 'rel=canonical') && substr_count($m, 'robots') === 1, $m);
echo ($n - $bad) . " of $n admin checks passed\n"; exit($bad ? 1 : 0);
