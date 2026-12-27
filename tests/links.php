<?php
/** Prints the addresses of the pages made by fixtures.php. A separate run, because WooCommerce reads its address settings at start. */
flush_rewrite_rules();
$lab = get_option('nsol_seo_lab');
$out = ['home' => home_url('/'), 'shop' => get_permalink(wc_get_page_id('shop')), 'cart' => wc_get_cart_url(), 'checkout' => wc_get_checkout_url(),
    'account' => wc_get_page_permalink('myaccount'), 'author' => get_author_posts_url(1)];
foreach ($lab['terms'] as $k => $id) $out[$k] = get_term_link($id);
foreach ($lab['posts'] as $k => $id) $out[$k] = get_permalink($id);
echo "\n" . wp_json_encode($out);
