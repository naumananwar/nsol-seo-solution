<?php
/**
 * Fills an EMPTY test shop. Run: wp eval-file tests/fixtures.php, then wp eval-file tests/links.php > fixtures.json
 * It changes settings and adds products, so it refuses to run unless NSOL_SEO_LAB=1.
 */
if (getenv('NSOL_SEO_LAB') !== '1') { fwrite(STDERR, "Set NSOL_SEO_LAB=1, on a throwaway site only.\n"); exit(1); }
require_once ABSPATH . 'wp-admin/includes/image.php';
WC_Install::create_pages();
update_option('woocommerce_currency', 'PKR'); update_option('woocommerce_default_country', 'PK:SD'); update_option('woocommerce_price_num_decimals', 0);
update_option('woocommerce_coming_soon', 'no');
update_option('blogdescription', 'TAGLINE-NOT-A-DESCRIPTION');
global $wp_rewrite; $wp_rewrite->set_permalink_structure('/%postname%/'); update_option('posts_per_page', 2);
update_option('nsol_seo_shop', NSOL_SEO_Shop_Settings::sanitize([
    'shop_name' => '', 'brand' => 'Lab "Brand"', 'phone' => '+920000000', 'delivery_fee' => '300', 'free_over' => '5,000', 'delivery_min' => '5', 'delivery_max' => '7',
    'return_days' => '14', 'refund_type' => 'refund', 'customer_pays' => '1', 'condition' => 'new', 'social' => "https://example.test/a\nhttps://example.test/b",
    'hide_account' => '1', 'hide_search' => '1', 'hide_filtered' => '1', 'hide_empty' => '1', 'sitemap_authors' => '1',
]));
$image = function ($n) {
    $f = wp_upload_bits("nseo-lab-$n.png", null, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => "p$n", 'post_status' => 'inherit'], $f['file']);
    wp_update_attachment_metadata($id, ['width' => 1, 'height' => 1, 'file' => _wp_relative_upload_path($f['file'])]);
    return $id;
};
$img = [$image(1), $image(2), $image(3)];
$term = function ($name, $tax, $args = [], $meta = []) {
    $id = wp_insert_term($name, $tax, $args)['term_id'];
    foreach ($meta as $k => $v) update_term_meta($id, "_nsol_seo_$k", $v);
    return $id;
};
$plain  = $term('Dhanak & Wool', 'product_cat');
$own    = $term('Khaddar', 'product_cat', ['description' => 'Term text'], ['title' => 'Own "cat" title & more', 'description' => 'Own <cat> description', 'heading' => 'Own cat heading']);
$empty  = $term('Emptycat', 'product_cat');
$hidden = $term('Hiddencat', 'product_cat', [], ['noindex' => '1']);
$tag    = $term('Everyday', 'product_tag', [], ['heading' => 'Own tag heading']);
$make = function ($class, $name, $props, $cats, $tags = []) { $p = new $class(); $p->set_name($name); $p->set_props($props); $p->set_category_ids($cats); $p->set_tag_ids($tags); $p->save(); return $p; };
$simple = $make('WC_Product_Simple', 'Sitara "3 Piece" & Shawl', ['regular_price' => 2500, 'image_id' => $img[0], 'gallery_image_ids' => [$img[1], $img[2]], 'short_description' => 'Soft suit.'], [$plain], [$tag]);
$sale   = $make('WC_Product_Simple', 'Sale Suit', ['regular_price' => 9000, 'sale_price' => 6000, 'date_on_sale_from' => '2026-01-05', 'image_id' => $img[0]], [$plain, $own], [$tag]);
$edge   = $make('WC_Product_Simple', 'Edge Suit', ['regular_price' => 5000], [$plain]);
$none   = $make('WC_Product_Simple', 'No Price Suit', [], [$own, $hidden]);
$var = new WC_Product_Variable(); $var->set_name('Variable Suit'); $a = new WC_Product_Attribute(); $a->set_name('Size'); $a->set_options(['S', 'L']); $a->set_visible(true); $a->set_variation(true);
$var->set_attributes([$a]); $var->set_category_ids([$own]); $var->save();
foreach (['S' => 1000, 'L' => 7000] as $o => $price) { $v = new WC_Product_Variation(); $v->set_parent_id($var->get_id()); $v->set_attributes(['size' => $o]); $v->set_regular_price($price); $v->save(); }
WC_Product_Variable::sync($var->get_id());
$hp = $make('WC_Product_Simple', 'Hidden Suit', ['regular_price' => 10], [$hidden]); update_post_meta($hp->get_id(), '_nsol_seo_noindex', '1');
$post = function ($a, $meta = []) { $id = wp_insert_post($a + ['post_status' => 'publish', 'post_type' => 'page']); foreach ($meta as $k => $v) update_post_meta($id, "_nsol_seo_$k", $v); return $id; };
$about = $post(['post_title' => 'About Us', 'post_content' => "Long text one two three.\n<!--nextpage-->Second page."]);
$canon = $post(['post_title' => 'Copy', 'post_content' => 'x'], ['canonical' => 'https://example.test/original/', 'noindex' => '1', 'title' => 'Own page & title', 'description' => 'Own page description']);
$secret = $post(['post_title' => 'Locked', 'post_content' => 'TOPSECRET words', 'post_password' => 'x']);
$blog = $post(['post_type' => 'post', 'post_title' => 'Post One', 'post_content' => 'Post words here']);
for ($i = 0; $i < 3; $i++) $post(['post_type' => 'post', 'post_title' => "More $i", 'post_content' => 'Words']);
$front = $post(['post_title' => 'Welcome', 'post_content' => '[lab-unknown id=&quot;5&quot;] Front page words for people. [/lab-unknown]']);
$news = $post(['post_title' => 'News']);
$shop = wc_get_page_id('shop');
foreach (['title' => 'Own shop title', 'heading' => 'Own shop heading'] as $k => $v) update_post_meta($shop, "_nsol_seo_$k", $v);
flush_rewrite_rules(); wc_update_product_lookup_tables();
update_option('nsol_seo_lab', ['front' => $front, 'news_id' => $news, 'terms' => ['cat' => $plain, 'owncat' => $own, 'emptycat' => $empty, 'hiddencat' => $hidden, 'tag' => $tag],
    'posts' => ['simple' => $simple->get_id(), 'sale' => $sale->get_id(), 'edge' => $edge->get_id(), 'noprice' => $none->get_id(), 'variable' => $var->get_id(), 'hiddenproduct' => $hp->get_id(),
        'about' => $about, 'copy' => $canon, 'locked' => $secret, 'post' => $blog, 'news' => $news]]);
